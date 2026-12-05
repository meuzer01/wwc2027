import { creerSocket } from './socket'
let moment = require('moment')
moment.locale('fr')

const socket = creerSocket()
const zone = $('#zoneJoueur')
const horlogehaute = $('#horlogehaute')
const infopause = $('#infopause')
const timerzone = $('#timerzone')
let pauseprev = 0
let periodeprev = 0
let phaseprev = 0

// À chaque (re)connexion au serveur temps réel, on resynchronise l'état de la partie
// (au cas où un changement de phase aurait eu lieu pendant une coupure)
socket.on('connect', function () {
  $.ajax({dataType: 'json', url: Routing.generate('api_game'), success: recuperation})
})

$(document).ready(function () {
  $('.autoferme').css('display', 'none')
  $.ajax({dataType: 'json', url: Routing.generate('api_game'), success: recuperation})
})

// --- Compte à rebours de la phase ---------------------------------------------
// fin : horodatage (s) de fin de phase fourni par le serveur ; decalage : écart entre
// l'horloge du serveur et celle du navigateur, pour un décompte juste même si l'ordinateur
// du joueur n'est pas à l'heure. L'intervalle ne fait qu'actualiser l'affichage (aucun appel serveur).
let finPhase = null
let decalageHorloge = 0
let enPause = false

// États visuels de la carte (styles dans assets/css/global.scss, #cardtimer) :
// normal, pause, dernière minute (contour qui pulse), temps écoulé. Plus de fond clignotant.
const ETATS_CHRONO = 'etat-pause etat-derniere-minute etat-ecoule'

function etatChrono (etat) {
  $('#cardtimer').removeClass(ETATS_CHRONO).addClass(etat ? 'etat-' + etat : '')
}

function afficherCompteRebours () {
  const $zone = $('#compterebours')
  if (finPhase === null) {
    $zone.text('--:--')
    etatChrono(enPause ? 'pause' : null)
    return
  }
  const restant = Math.max(0, Math.round(finPhase - (Date.now() / 1000 + decalageHorloge)))
  if (restant === 0) {
    $zone.text(enPause ? 'Reprise imminente' : 'Temps écoulé')
    $('#infopause2').text('')
    etatChrono('ecoule')
    return
  }
  // Format « 14 min 05 s » (et non « 14:05 », qui se confondrait avec une heure)
  const minutes = Math.floor(restant / 60)
  const secondes = String(restant % 60).padStart(2, '0')
  $zone.text(minutes > 0 ? minutes + ' min ' + secondes + ' s' : secondes + ' s')
  $('#infopause2').text(enPause ? 'avant la reprise' : 'restant')
  etatChrono(enPause ? 'pause' : (restant <= 60 ? 'derniere-minute' : null))
}

setInterval(afficherCompteRebours, 1000)

function recuperation (data) {
  var calendrier = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
  //redirige vers la fenetre de connexion si deco

  //chargement des différents indicateurs dans les différentes zones
  $('#periode').html(calendrier[data.periode])
  $('#horloge').html(data.timefinal)
  if (typeof data.banniere !== 'undefined') {
    afficherBanniere(data.banniere)
  }
  finPhase = data.fin || null
  if (data.maintenant) {
    decalageHorloge = data.maintenant - Date.now() / 1000
  }
  enPause = (data.etape === '1a' || data.etape === '2a')
  $('#infoglobale').html(data.message)
  $('#projetsfinis').html(data.projets_finis)

  //traitement de l'affichage de la bonne phase 1, 2 ou 3
  $('#phase1').removeClass('active')
  $('#phase2').removeClass('active')
  $('#phase3').removeClass('active')

  if (data.etape === '1a') {
    chargeEtape1A()
  } else if (data.etape === '1b') {
    chargeEtape1B()
  } else if (data.etape === '2a') {
    chargeEtape2A()
  } else if (data.etape === '2b') {
    chargeEtape2B()
  } else if (data.etape == 3) {
    chargeEtape3()
  }
  afficherBilanPenalites(data.etape)

  // actualise l'etat de l'entreprise si le jeu change de phase
  if (pauseprev != data.pause || periodeprev != data.periode || phaseprev != data.etape) {
    $.ajax({dataType: 'json', url: Routing.generate('api_etat'), success: actuEtat})
    $.ajax({dataType: 'json', url: Routing.generate('api_projets'), success: actuProjets})
  }
  afficherCompteRebours()
  pauseprev = data.pause
  periodeprev = data.periode
  phaseprev = data.etape

}


function chargeEtape1A () {
  $('#phase1').addClass('active')
  $('#phase2').removeClass('active')
  $('#phase3').removeClass('active')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'none')
  $('#saisie2b').css('display', 'none')
  $('#saisie2c').css('display', 'none')
  $('#infopause').html('Pause jusqu\'à ')
}

function chargeEtape1B () {
  $('#phase1').addClass('active')
  $('#phase2').removeClass('active')
  $('#phase3').removeClass('active')
  $('#infopause').html('Fin à ')
  $('#saisie1').css('display', 'block')
  $('#saisie2a').css('display', 'none')
  $('#saisie2b').css('display', 'none')
  $('#saisie2c').css('display', 'none')
}

function chargeEtape2A () {
  $('#phase2').addClass('active')
  $('#phase1').removeClass('active')
  $('#phase3').removeClass('active')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'none')
  $('#saisie2b').css('display', 'none')
  $('#saisie2c').css('display', 'none')
  $('#infopause').html('Pause jusqu\'à ')
}

function chargeEtape2B () {
  $('#phase2').addClass('active')
  $('#phase1').removeClass('active')
  $('#phase3').removeClass('active')
  $('#infopause').html('Fin à ')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'block')
  $('#saisie2b').css('display', 'block')
  $('#saisie2c').css('display', 'block')
}

// Bilan ludique des pénalités : uniquement après le calcul de fin de mois (étape 3)
let bilanCharge = false
function afficherBilanPenalites (etape) {
  if (etape == 3) {
    if (!bilanCharge) {
      bilanCharge = true
      $('#bilan-penalites').load(Routing.generate('api_bilan_penalites'))
    }
  } else {
    bilanCharge = false
    $('#bilan-penalites').empty()
  }
}

function chargeEtape3 () {
  $('#phase3').addClass('active')
  $('#phase1').removeClass('active')
  $('#phase2').removeClass('active')
  $('#infopause').html('Fin à ')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'none')
  $('#saisie2b').css('display', 'none')
  $('#saisie2c').css('display', 'none')
}

/******************/
/** SocketIO     **/
/******************/

// --- Bannière 3D de l'agence (dossier /banniere/) -------------------------------
// Chargée seulement si le maître l'a activée ET si le joueur l'a dépliée : sinon l'iframe est
// vidée, pour ne pas faire tourner la 3D inutilement sur le PC du joueur.
const CLE_BANNIERE_REPLIEE = 'wwc-banniere-repliee'
let banniereActive = !$('#zone-banniere').hasClass('d-none')

function banniereRepliee () {
  try {
    return window.localStorage.getItem(CLE_BANNIERE_REPLIEE) === '1'
  } catch (e) {
    return false
  }
}

function memoriserBanniereRepliee (repliee) {
  try {
    window.localStorage.setItem(CLE_BANNIERE_REPLIEE, repliee ? '1' : '0')
  } catch (e) {
    // stockage indisponible (navigation privée...) : le choix ne sera simplement pas retenu
  }
}

function majCadreBanniere () {
  const $zone = $('#zone-banniere')
  const $cadre = $('#cadre-banniere')
  const doitTourner = banniereActive && !banniereRepliee()
  $zone.toggleClass('d-none', !banniereActive)
  if (doitTourner && !$cadre.attr('src')) {
    $cadre.attr('src', $zone.data('src'))
  } else if (!doitTourner && $cadre.attr('src')) {
    $cadre.removeAttr('src')
  }
  $('#libelle-banniere').text(banniereRepliee() ? 'déplier ▼' : 'replier ▲')
}

function afficherBanniere (active) {
  banniereActive = !!active
  majCadreBanniere()
}

// La bannière relit tout de suite les données du jeu (au lieu d'attendre ses 20 s)
function rafraichirBanniere () {
  const cadre = document.getElementById('cadre-banniere')
  if (cadre && cadre.getAttribute('src') && cadre.contentWindow) {
    cadre.contentWindow.postMessage({type: 'wwc-rafraichir'}, window.location.origin)
  }
}

$(document).ready(function () {
  // État replié mémorisé : on l'applique sans animation
  if (banniereRepliee()) {
    $('#corps-banniere').removeClass('show')
    $('#bouton-banniere').attr('aria-expanded', 'false')
  }
  majCadreBanniere()
  $('#corps-banniere')
    .on('shown.bs.collapse', function () { memoriserBanniereRepliee(false); majCadreBanniere() })
    .on('hidden.bs.collapse', function () { memoriserBanniereRepliee(true); majCadreBanniere() })
})

// Le maître active ou désactive la bannière : effet immédiat
socket.on('banniere', function (data) {
  afficherBanniere(data && data.active)
})

// Retour arrière décidé par le maître : on recharge toute la page pour retrouver
// les saisies et les chiffres de l'étape restaurée
socket.on('retourArriere', function () {
  window.location.reload()
})

socket.on('changeEtape', function (data) {
  setTimeout(rafraichirBanniere, 1500)
  $.ajax({dataType: 'json', url: Routing.generate('api_game'), success: recuperation})
})


/******************/
/** FIN SocketIO **/
/******************/


// fonction gérant l'actu des différent parametre de l'equipe
function actuEtat (data) {
  let total = data.nb_employes

  $('#nb_employes').html(total)

  $('#ca').html(data.produit_ca)

  $('#benefice').html(data.benefice)

  $('#tresorerie').html(data.passif_resultat)
  $('#projetsfinis').html(data.projets_finis)
}


// fonction gérant l'actu des différents projets
function actuProjets (data) {
  // liste des projets avec le formulaire d'affectation des ressources ...  etape 2
  $('#affectprojet').load(Routing.generate('api_listeprojets'))

  // formulaire d'embauche , freelands... etape 2
  $('#affectgeneral').load(Routing.generate('api_gestionglobale'))

  // formulaire pour répondre aux offres ... etape 1
  $('#affectlisteoffres').load(Routing.generate('api_listeoffres'))

  //  liste des résultat des offres ... etape 2
  $('#affectresultatsoffres').load(Routing.generate('api_resultatoffres'))

  // affichage de la situation de l'entreprise (toute phase)
  $('#affectesituation').load(Routing.generate('api_situation'))

  //affiche la liste des projets en cours (et aussi ceux qui sont finis) (toute phase)
  $('#affectprojetsencours').load(Routing.generate('api_projetsencours'))

  //affiche les graphique (toute phase)
  $('#graphiques').load(Routing.generate('api_graphs'))
  //affiche les médailles
  $('#vosmedailles').load(Routing.generate('api_vosmedailles'))
}

// phase1: gestion "declinaison" de l'offre / acceptation de l'offre lors du clique sur les boutons
$(document).on('click', '.affectlisteoffreschoix', function () {
  let $obj = $(this)
  let champ = 'candidate'
  let valeur = $(this).attr('data-valeur')
  let proposition = 'of_' + $(this).attr('data-proposition')
  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_affectation_offre'),
    data: {
      proposition: proposition,
      champ: champ,
      valeur: valeur
    },
    success: function (data) {
      socket.emit('setAffectationOffre', data)
      console.log(data)
      if (data.valeur === true) {
        $obj.parent().parent().parent().parent().children('.parametrage').css('display', 'block')
      } else {
        $obj.parent().parent().parent().parent().children('.parametrage').css('display', 'none')
      }
    }
  })
})

$(document).on('input', '#affectlisteoffres .changeoffre', function (event) {
  let role = $(this).attr('data-champ')
  let valeur = $(this).val()
  let propo = 'of_' + $(this).attr('data-proposition')

  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_repond_offre'),
    data: {
      role: role,
      valeur: valeur,
      proposition: propo
    },
    success: function (data) {
      socket.emit('setRepondOffre', data)
      $('#confirm_' + role + '_' + data.id).empty().html('Vous avez saisi : ' + data[role])
    }
  })
})


$(document).on('change', '#affectlisteoffres .changeliste', function () {
  let role = $(this).attr('data-champ')
  let valeur = $(this).val()
  let propo = 'of_' + $(this).attr('data-proposition')

  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_repond_offre'),
    data: {
      role: role,
      valeur: valeur,
      proposition: propo
    },
    success: function (data) {
      socket.emit('setRepondOffre', data)
    }
  })
})

//phase2: setAffectationProposition > actionneur pour la validation du formulaire des affectations projet

$(document).on('input', '.champprojet', function (event) {
  let champ = $(this).attr('data-role')
  let valeur = $(this).val()
  let proposition = 'of_' + $(this).attr('data-proposition')
  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_affectation_proposition'),
    data: {
      proposition: proposition,
      champ: champ,
      valeur: valeur
    },
    success: function(data) {
      socket.emit('setAffectationProposition', data)
      $('#confirm_'+ data.role +'_' +data.proposition).empty().html('Vous avez saisi : ' + data.nbjourtravailprevu + ' jour(s)')
    }
  })
})

//phase2: setAffectationGenerale > actionneur pour la validation du formulaire Generale

$(document).on('input', '.changeglobal', function (event) {
  //$('#affectgeneral').delegate('.changeglobal', 'keyup', function (event) {

  let role = $(this).data('role')
  let valeur = $(this).val()
  let type = $(this).data('type')
  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_affectation_generale'),
    data: {
      role: role,
      type: type,
      valeur: valeur
    },
    success: function(data) {
      socket.emit('setAffectationGenerale', data)
      $('#confirm_'+ data.type +'_' +data.equipe).empty().html('Vous avez saisi : ' + data.valeur + ' '+data.unite)
    }
  })

})

//phase2: setAffectationGenerale > actionneur pour la validation du formulaire des affectations general
$(document).on('change', '.changeliste', function (event) {
  let role = $(this).data('role')
  let valeur = $(this).val()
  let type = $(this).data('type')

  $.ajax({
    method: 'POST',
    url: Routing.generate('api_set_affectation_generale'),
    data: {
      role: role,
      type: type,
      valeur: valeur
    },
    success: function(data) {
      socket.emit('setAffectationGenerale', data)
      $('#confirm_'+ data.type +'_' +data.equipe).empty().html('Vous avez saisi : ' + data.valeur + ' '+data.unite)
    }
  })

})
