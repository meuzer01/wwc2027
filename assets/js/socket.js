import { io } from 'socket.io-client'

/**
 * Connexion au serveur temps réel (server.js).
 * L'adresse et le jeton signé sont fournis par la page (window.WWC_SOCKET, voir base.html.twig).
 * Si le temps réel n'est pas configuré, on renvoie un objet inerte pour que la page fonctionne quand même.
 */
export function creerSocket () {
  const conf = window.WWC_SOCKET
  if (!conf || !conf.url || !conf.token) {
    console.warn('Temps réel non configuré : les mises à jour nécessiteront un rechargement de la page.')
    // Objet inerte ; si un accusé de réception est attendu, on le déclenche tout de suite
    return { on () {}, emit (evenement, donnees, ack) { if (typeof ack === 'function') { ack() } } }
  }

  const socket = io(conf.url, {
    auth: { token: conf.token },
    withCredentials: true
  })

  socket.on('connect_error', (err) => {
    console.warn('Connexion au serveur temps réel impossible :', err.message)
  })

  return socket
}
