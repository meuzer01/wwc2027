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

// Étape 2B : une saisie de joueur vient d'arriver. La valeur clignote, l'onglet de l'équipe est
// marqué d'une pastille (retirée quand le maître ouvre l'onglet) et l'heure de la saisie est notée.
function signalerSaisie ($cible, equipe) {
  $cible.removeClass('maj-flash')
  void $cible.get(0)?.offsetWidth // relance l'animation même si elle est en cours
  $cible.addClass('maj-flash')
  if (equipe) {
    const $onglet = $('.nav-link[data-equipe="' + equipe + '"]')
    if (!$onglet.hasClass('active')) {
      $onglet.addClass('saisie-recente')
    }
    const heure = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    $('#derniere-saisie-' + equipe).text('· dernière saisie à ' + heure)
  }
}
$(document).on('shown.bs.tab click', '.nav-link[data-equipe]', function () {
  $(this).removeClass('saisie-recente')
})

socket.on('setAffectationProposition', function(data) {
  const $cible = $('#confirm_'+ data.role +'_' +data.proposition)
  $cible.html(data.nbjourtravailprevu + ' jour(s)')
  signalerSaisie($cible, data.equipe)
})

socket.on('setAffectationGenerale', function(data) {
  const $cible = $('#confirm_'+ data.type +'_' +data.equipe)
  $cible.text(data.valeur + ' ' + data.unite + (data.type === 'materiel' ? ' supplémentaire(s)' : ''))
  signalerSaisie($cible, data.equipe)
  if (data.typeCapacite) {
    signalerSaisie($('#capacite_'+ data.typeCapacite +'_' +data.equipe).text(data.totaljour))
  }
})

// Indicateur de connexion au serveur temps réel (étape 2B). Après une coupure, les saisies faites
// pendant la coupure n'ont pas été reçues : on recharge le contenu de l'étape pour repartir à jour.
let tempsReelConnecte = false
let tempsReelCoupe = false
function afficherEtatTempsReel () {
  const $etat = $('#etat-temps-reel')
  $etat.toggleClass('connecte', tempsReelConnecte).toggleClass('deconnecte', !tempsReelConnecte && tempsReelCoupe)
  $etat.find('.texte').text(tempsReelConnecte
    ? 'Temps réel : connecté'
    : (tempsReelCoupe ? 'Temps réel : coupé, nouvelle tentative… (actualisez la page si cela dure)' : 'Temps réel : connexion…'))
}
socket.on('connect', function () {
  const reprise = tempsReelCoupe
  tempsReelConnecte = true
  tempsReelCoupe = false
  if (reprise && $('#etat-temps-reel').length) {
    // Rattrapage des saisies manquées
    $.get(Routing.generate('maitre_phase2b'), function (html) {
      const ongletActif = $('.nav-link.active[data-equipe]').data('equipe')
      $('#maitre-body').html(html)
      if (ongletActif) {
        $('.nav-link[data-equipe="' + ongletActif + '"]').get(0)?.click()
      }
      afficherEtatTempsReel()
    })
  }
  afficherEtatTempsReel()
})
socket.on('disconnect', function () {
  tempsReelConnecte = false
  tempsReelCoupe = true
  afficherEtatTempsReel()
})
socket.on('connect_error', function () {
  tempsReelConnecte = false
  tempsReelCoupe = true
  afficherEtatTempsReel()
})
$(function () {
  if (!window.WWC_SOCKET || !window.WWC_SOCKET.url) {
    $('#etat-temps-reel .texte').text('Temps réel non configuré : actualisez la page pour voir les saisies')
  } else {
    if (socket.connected) {
      tempsReelConnecte = true
    }
    afficherEtatTempsReel()
  }
})

// Étape 2B : bilan des saisies, à la demande du maître uniquement (rien n'est envoyé aux joueurs)
$(document).on('click', '#btn-analyse-saisies', function () {
  const $bouton = $(this)
  const $panneau = $('#analyse-saisies')
  $bouton.prop('disabled', true).text('Analyse en cours…')
  $.ajax({
    url: Routing.generate('maitre_analyse_saisies'),
    success: function (html) {
      $panneau.html(html).addClass('visible')
      $panneau.get(0).scrollIntoView({ behavior: 'smooth', block: 'start' })
    },
    error: function (xhr) {
      $panneau.html('<p class="text-danger mb-0">Analyse impossible (code ' + xhr.status + ').</p>').addClass('visible')
    },
    complete: function () {
      $bouton.prop('disabled', false).text('🔄 Relancer l\'analyse des saisies')
    }
  })
})


// Étape 2A : attribuer ou refuser un projet à une équipe (enregistré immédiatement)
function afficherDecision ($groupe, valeur) {
  $groupe.find('label').each(function () {
    const v = $(this).find('input').val()
    const actif = v === valeur
    if (v === 'V') {
      $(this).toggleClass('btn-success', actif).toggleClass('btn-outline-success bg-white', !actif)
    } else {
      $(this).toggleClass('btn-danger', actif).toggleClass('btn-outline-danger bg-white', !actif)
    }
  })
}

// Bas du tableau de l'étape 2A : nombre de projets attribués à chaque équipe
// (une équipe à 0 est surlignée : aide à équilibrer les attributions)
function majCompteursAttribution () {
  $('.compteur-attribution').each(function () {
    const equipe = $(this).data('equipe')
    const n = $('.valideproposition[data-equipe="' + equipe + '"][value="V"]:checked').length
    $(this).text(n === 0 ? 'aucun' : n).toggleClass('zero', n === 0)
  })
}
$(majCompteursAttribution)

$(document).on('change', '.valideproposition', function () {
  majCompteursAttribution()
  const $input = $(this)
  $input.closest('td.cellule').toggleClass('attribue', $input.val() === 'V')
  const $groupe = $input.closest('.groupe-decision')
  const $etat = $groupe.siblings('.etat-enregistrement')
  const valeur = $input.val()
  afficherDecision($groupe, valeur)
  $etat.removeClass('text-danger').addClass('text-muted').text('…')

  $.ajax({
    method: 'POST',
    data: {
      proposition: $input.data('proposition'),
      decision: valeur
    },
    url: Routing.generate('api_maitre_decison'),
    success: function () {
      $etat.text('✓ enregistré')
    },
    error: function () {
      $etat.removeClass('text-muted').addClass('text-danger').text('erreur : non enregistré')
    }
  })
})

// Bulles d'aide (ex. étape 1A : équipes à qui une offre a été attribuée).
// Délégation : fonctionne aussi pour le contenu chargé après coup dans la page.
$(document).on('mouseenter focus', '[data-toggle="tooltip"]', function () {
  $(this).tooltip('show')
})

// Bannière 3D des joueurs : activation / désactivation par le maître, appliquée en temps réel
$(document).on('change', '#interrupteur-banniere', function () {
  const $interrupteur = $(this)
  const active = $interrupteur.is(':checked')
  const $etat = $('#etat-banniere')
  $interrupteur.prop('disabled', true)
  $etat.text('…')
  $.ajax({
    method: 'POST',
    url: Routing.generate('api_maitre_banniere'),
    data: {active: active ? 1 : 0},
    success: function (data) {
      socket.emit('banniere', {active: data.active})
      $etat.text(data.active ? '✓ affichée chez les joueurs' : '✓ masquée chez les joueurs')
    },
    error: function () {
      $interrupteur.prop('checked', !active)
      $etat.text('erreur : non enregistré')
    },
    complete: function () {
      $interrupteur.prop('disabled', false)
    }
  })
})
