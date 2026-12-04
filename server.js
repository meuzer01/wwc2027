/*
 * Serveur temps réel WWC (socket.io)
 *
 * Relaie les événements entre le maître du jeu et les joueurs :
 *  - maître -> joueurs de la partie : changement de phase, d'heure, retour arrière, bannière 3D ;
 *  - joueur -> maître de la partie : saisies dans les formulaires.
 *
 * Chaque connexion doit présenter un jeton signé par Symfony (voir src/Twig/SocketExtension.php).
 * Le jeton indique le rôle (maître ou joueur), la partie et l'équipe : un client ne peut donc ni se
 * faire passer pour le maître, ni écrire au nom d'une autre équipe.
 *
 * Configuration (variables d'environnement, ou fichiers .env / .env.local du projet) :
 *  SOCKET_SECRET          secret partagé avec Symfony (obligatoire)
 *  SOCKET_PORT            port d'écoute (défaut 8080)
 *  SOCKET_ALLOWED_ORIGINS origines autorisées, séparées par des virgules (ex. https://wwc.exemple.fr)
 *  SOCKET_SSL_CERT / SOCKET_SSL_KEY  chemins du certificat et de la clé pour servir en HTTPS
 *                         (inutile si un proxy nginx gère le HTTPS devant ce serveur)
 *
 * Lancement : node server.js
 */
const fs = require('fs')
const path = require('path')
const crypto = require('crypto')
const { Server } = require('socket.io')

// --- Configuration ----------------------------------------------------------

function lireFichierEnv (fichier) {
  const valeurs = {}
  if (!fs.existsSync(fichier)) {
    return valeurs
  }
  for (const ligne of fs.readFileSync(fichier, 'utf8').split('\n')) {
    const m = ligne.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$/)
    if (m) {
      valeurs[m[1]] = m[2].replace(/^["']|["']$/g, '')
    }
  }
  return valeurs
}

// Ordre de priorité : variables d'environnement > .env.local > .env
const config = Object.assign(
  {},
  lireFichierEnv(path.join(__dirname, '.env')),
  lireFichierEnv(path.join(__dirname, '.env.local')),
  process.env
)

const SECRET = config.SOCKET_SECRET
const PORT = parseInt(config.SOCKET_PORT || '8080', 10)
const ORIGINES = (config.SOCKET_ALLOWED_ORIGINS || '').split(',').map(o => o.trim()).filter(Boolean)

if (!SECRET) {
  console.error('SOCKET_SECRET manquant : définissez-le dans .env.local (le même que pour Symfony).')
  process.exit(1)
}

// --- Serveur HTTP(S) --------------------------------------------------------

function repondre (req, res) {
  // Page de contrôle : permet de vérifier que le serveur tourne
  res.writeHead(200, { 'Content-Type': 'text/plain; charset=utf-8' })
  res.end('Serveur temps réel WWC : OK\n')
}

let server
if (config.SOCKET_SSL_CERT && config.SOCKET_SSL_KEY) {
  server = require('https').createServer({
    cert: fs.readFileSync(config.SOCKET_SSL_CERT),
    key: fs.readFileSync(config.SOCKET_SSL_KEY)
  }, repondre)
} else {
  server = require('http').createServer(repondre)
}

const io = new Server(server, {
  cors: { origin: ORIGINES.length > 0 ? ORIGINES : false, credentials: true }
})

// --- Authentification par jeton signé ----------------------------------------

function verifierJeton (jeton) {
  if (typeof jeton !== 'string' || !jeton.includes('.')) {
    return null
  }
  const [charge, signature] = jeton.split('.')
  const attendue = crypto.createHmac('sha256', SECRET).update(charge).digest('base64url')
  const a = Buffer.from(signature)
  const b = Buffer.from(attendue)
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
    return null
  }
  let donnees
  try {
    donnees = JSON.parse(Buffer.from(charge, 'base64url').toString('utf8'))
  } catch (e) {
    return null
  }
  if (!donnees.exp || donnees.exp < Date.now() / 1000) {
    return null
  }
  if (!['maitre', 'joueur'].includes(donnees.role) || !donnees.game) {
    return null
  }
  if (donnees.role === 'joueur' && !donnees.equipe) {
    return null
  }
  return donnees
}

io.use((socket, next) => {
  const identite = verifierJeton(socket.handshake.auth && socket.handshake.auth.token)
  if (!identite) {
    return next(new Error('non autorisé'))
  }
  socket.data.identite = identite
  next()
})

// --- Salons et relais des événements ------------------------------------------

const salonPartie = game => `partie:${game}`
const salonMaitre = game => `maitre:${game}`

// Événements envoyés par le maître et diffusés à toute la partie
const EVENEMENTS_MAITRE = ['changeEtape', 'changeHeure', 'retourArriere', 'banniere']
// Événements envoyés par un joueur et transmis au seul maître de sa partie
const EVENEMENTS_JOUEUR = ['setAffectationOffre', 'setRepondOffre', 'setAffectationProposition', 'setAffectationGenerale']

io.on('connection', (socket) => {
  const { role, game, equipe } = socket.data.identite
  socket.join(salonPartie(game))

  if (role === 'maitre') {
    socket.join(salonMaitre(game))
    for (const evenement of EVENEMENTS_MAITRE) {
      socket.on(evenement, (data, ack) => {
        socket.to(salonPartie(game)).emit(evenement, data)
        // Accusé de réception : le maître peut recharger sa page sans perdre le message
        if (typeof ack === 'function') {
          ack()
        }
      })
    }
  } else {
    for (const evenement of EVENEMENTS_JOUEUR) {
      socket.on(evenement, (data) => {
        if (data === null || typeof data !== 'object') {
          return
        }
        // L'équipe est celle du jeton, jamais celle annoncée par le client
        io.to(salonMaitre(game)).emit(evenement, Object.assign({}, data, { equipe }))
      })
    }
  }

  console.log(`${new Date().toLocaleTimeString('fr-FR')} connexion ${role} (partie ${game}${equipe ? ', équipe ' + equipe : ''})`)
})

// Heure de référence diffusée à tous les clients (un seul minuteur pour tout le serveur)
setInterval(() => {
  io.emit('realHeure', Date.now())
}, 5000)

server.listen(PORT, () => {
  console.log(`Serveur temps réel WWC à l'écoute sur le port ${PORT}`)
  console.log(`Origines autorisées : ${ORIGINES.length > 0 ? ORIGINES.join(', ') : 'aucune (définir SOCKET_ALLOWED_ORIGINS)'}`)
})
