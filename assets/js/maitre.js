import { creerSocket } from './socket'

const socket = creerSocket()
const Routing = require('./Routing');
const DUREE_PAR_DEFAUT = 15 // minutes

// Durée (en minutes) saisie par le maître pour l'étape qui commence
function dureeSaisie () {
  const duree = parseInt($('#btn-duree').val(), 10)
  return Number.isNaN(duree) || duree < 1 ? DUREE_PAR_DEFAUT : Math.min(duree, 240)
}

// Les boutons sont désactivés pendant le traitement : un double clic ne peut rien faire deux fois
function bloquerNavigation (bloque) {
  $('#btn-suivant, #btn-precedent').prop('disabled', bloque)
}

// Prévient les joueurs, attend l'accusé de réception du serveur temps réel, puis recharge la page
// (recharger immédiatement couperait la connexion avant l'envoi du message)
function prevenirPuisRecharger (evenement, donnees) {
  let fait = false
  const recharger = function () {
    if (!fait) {
      fait = true
      window.location.reload()
    }
  }
  socket.emit(evenement, donnees, recharger)
  setTimeout(recharger, 1500) // serveur temps réel injoignable : on recharge quand même
}

function afficherErreur (xhr) {
  const message = xhr.responseJSON && xhr.responseJSON.erreur
    ? xhr.responseJSON.erreur
    : 'Une erreur est survenue (code ' + xhr.status + ').'
  alert(message + '\n\nLa page va être rechargée pour afficher l\'état réel de la partie.')
  window.location.reload()
}

// Étape suivante : le serveur sauvegarde l'étape terminée, fait les traitements
// (calcul de fin de mois à l'entrée de l'étape 3...) puis on prévient les joueurs.
$(document).on('click', '#btn-suivant', function () {
  bloquerNavigation(true)
  $('#maitre-body').html('<p class="text-muted">Changement d\'étape en cours…</p>')
  $.ajax({
    type: 'POST',
    url: Routing.generate('api_maitre_update_fin_phase'),
    data: {
      etape: $(this).data('phasesuivante'),
      duree: dureeSaisie()
    },
    success: function (data) {
      prevenirPuisRecharger('changeEtape', {etape: data.etape})
    },
    error: afficherErreur
  })
})

// Étape précédente : restauration de l'état de la partie à la fin de l'étape précédente
$(document).on('click', '#btn-precedent', function () {
  if (!window.confirm($(this).data('confirmation'))) {
    return
  }
  bloquerNavigation(true)
  $('#maitre-body').html('<p class="text-muted">Retour à l\'étape précédente en cours…</p>')
  $.ajax({
    type: 'POST',
    url: Routing.generate('api_maitre_retour_arriere'),
    data: {
      duree: dureeSaisie()
    },
    success: function (data) {
      // Les joueurs rechargent leur page pour retrouver leurs saisies d'alors
      prevenirPuisRecharger('retourArriere', {etape: data.etape, periode: data.periode})
    },
    error: afficherErreur
  })
})

$(document).on('click', '.visibiliteOffre', function (e) {
  e.preventDefault()
  let visibilite = $(this).data('visibilite')
  let obj = $(this)
  $.ajax({
    type: 'POST',
    data: {
      offre: obj.data('offre'),
      visibilite: visibilite
    },
    url: Routing.generate('api_maitre_visibilite'),
    success: function () {
      if (visibilite === 'M') {
        obj.removeClass('btn-danger').addClass('btn-success').text('Offre masquée, la rendre visible')
        obj.data('visibilite', 'A')
      } else {
        obj.removeClass('btn-success').addClass('btn-danger').text('Offre visible, la masquer')
        obj.data('visibilite', 'M')
      }
    }

  })

})
socket.on('setAffectationOffre', function(data) {
  console.log(data)
  if (data.valeur == 0) {
    $('#rep_' + data.equipe + '_' + data.offre).addClass('error').removeClass('success').empty().html('Proposition déclinée');
  } else if (data.valeur == 1) {
    $('#rep_' + data.equipe + '_' + data.offre).addClass('success').removeClass('error').empty().html('Proposition acceptée');
  }
})

socket.on('setRepondOffre', function(data) {
  console.log(data)
  if (data.role === 'prix') {
    $('#rep_' + data.equipe + '_' + data.offre).html('Proposition acceptée ('+data.prix+' €, '+data.typeprojet+')');
  }

  if (data.role === 'typeprojet') {
    $('#rep_' + data.equipe + '_' + data.offre).html('Proposition acceptée ('+data.prix+' €, '+data.typeprojet+')');
  }
})

socket.on('setAffectationProposition', function(data) {
  console.log(data)
  $('#confirm_'+ data.role +'_' +data.proposition).empty().html(data.nbjourtravailprevu + ' jour(s)')
})

socket.on('setAffectationGenerale', function(data) {
  console.log(data)
  $('#confirm_'+ data.type +'_' +data.equipe).empty().html(data.valeur + ' ' + data.unite)
  $('#capacite_'+ data.typeCapacite +'_' +data.equipe).empty().html(data.totaljour)
})


//accepte ou refuse les propositions des équipes (étape 2A)
$(document).on('click', '.valideproposition', function () {
  let $obj = $(this)
  let proposition = $(this).data('proposition')

  $.ajax({
    method: 'POST',
    data: {
      proposition: proposition,
      decision: $(this).val()
    },
    url: Routing.generate('api_maitre_decison'),
    success: function (data) {

    }
  })
})
