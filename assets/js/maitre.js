import { creerSocket } from './socket'

const socket = creerSocket()
const Routing = require('./Routing');
const calendrier = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
const DUREE_PAR_DEFAUT = 15 // minutes

// Durée (en minutes) saisie par le maître pour l'étape qui commence
function dureeSaisie () {
  const duree = parseInt($('#btn-duree').val(), 10)
  return Number.isNaN(duree) || duree < 1 ? DUREE_PAR_DEFAUT : Math.min(duree, 240)
}

// Enregistre la nouvelle phase et sa durée, puis prévient les joueurs en temps réel.
// retour = true quand on revient en arrière (bouton Précédent) : pas de nouveau mois.
function changerPhase (etape, retour) {
  $.ajax({
    type: 'POST',
    data: {
      etape: etape,
      duree: dureeSaisie(),
      retour: retour ? 1 : 0
    },
    url: Routing.generate('api_maitre_update_fin_phase'),
    success: function (data) {
      $('#btn-fin').text(data.heure)
      socket.emit('changeEtape', {etape: etape})
      $.ajax({dataType: 'json', url: Routing.generate('api_game_maitre'), success: function (jeu) {
        $('#btn-periode').html(calendrier[jeu.periode])
      }})
    }
  })
}

$(document).on('click','#btn-suivant', function(){
  $('#maitre-body').empty().load($(this).data('href'));
  //envoi du changement de phase
  changerPhase($(this).data('phasesuivante'), false)

  var $btnPrecedent =  $('#btn-precedent');
  if ($(this).data('phasesuivante') === '1b') {
    //Je suis sur la phase 1B
    $(this).data('href', Routing.generate('maitre_phase2a'))
    $(this).data('phasesuivante', '2a')
    $('#btn-titre').empty().append('Phase 1B. "propositions" des joueurs (joueurs en play)')
    $btnPrecedent.show();
    $btnPrecedent.data('href', Routing.generate('maitre_phase1a'))
    $btnPrecedent.data('phaseprecedente','1a')

  } else if ($(this).data('phasesuivante') === '2a') {
    //Je suis sur la phase 2A
    $(this).data('href', Routing.generate('maitre_phase2b'))
    $(this).data('phasesuivante', '2b')
    $('#btn-titre').empty().append('Phase 2A. "Résultats de la consultation" (joueurs en pause)')

    $btnPrecedent.data('href', Routing.generate('maitre_phase1b'))
    $btnPrecedent.data('phaseprecedente','1b')
    $btnPrecedent.show();
  } else if ($(this).data('phasesuivante') === '2b') {

    //Je suis sur la phase 2B
    $(this).data('href', Routing.generate('maitre_phase3'))
    $(this).data('phasesuivante', '3')
    $('#btn-titre').empty().append('Phase 2B. "Affectation des ressources" (joueurs en play)')
    $btnPrecedent.data('href', Routing.generate('maitre_phase2a'))
    $btnPrecedent.data('phaseprecedente','2a')
    $btnPrecedent.show();
  } else if ($(this).data('phasesuivante') == 3) {

    //Je suis sur la phase 3
    $(this).data('href', Routing.generate('maitre_phase1a'))
    $(this).data('phasesuivante', '1a')
    $('#btn-titre').empty().append('Phase 3. "Résultats de la période" (joueurs en play)')
    $btnPrecedent.hide();
  } else if ($(this).data('phasesuivante') === '1a') {
    //Je suis sur la phase 1A
    $(this).data('phasesuivante', '1b')
    $('#btn-titre').empty().append('Phase 1A. Création de "l\'appel d\'offre". (joueurs en pause)')
    $(this).data('href', Routing.generate('maitre_phase1b'))
    $btnPrecedent.hide()
  }
})

$(document).on('click','#btn-precedent', function(){
  $('#maitre-body').empty().load($(this).data('href'));
  var $btnSuivant = $('#btn-suivant');
  //envoi du changement de phase (enregistrée en base, puis diffusée aux joueurs)
  changerPhase($(this).data('phaseprecedente'), true)
  if ($(this).data('phaseprecedente') === '1b') {
    //Je suis sur la phase 1B
    $(this).data('href', Routing.generate('maitre_phase1a'))
    $(this).data('phaseprecedente', '1a')
    $('#btn-titre').empty().append('Phase 1B. "propositions" des joueurs (joueurs en play)')
    $btnSuivant.data('href', Routing.generate('maitre_phase2a'))
    $btnSuivant.data('phasesuivante','2a')
  } else if ($(this).data('phaseprecedente') === '2a') {
    //Je suis sur la phase 2A
    $(this).data('href', Routing.generate('maitre_phase1b'))
    $(this).data('phaseprecedente', '1b')
    $('#btn-titre').empty().append('Phase 2A. "Résultats de la consultation" (joueurs en pause)')

    $btnSuivant.data('href', Routing.generate('maitre_phase2b'))
    $btnSuivant.data('phasesuivante','2b')
  } else if ($(this).data('phaseprecedente') === '1a') {
    //Je suis sur la phase 1A
    $(this).hide()
    $('#btn-titre').empty().append('Phase 1A. Création de "l\'appel d\'offre". (joueurs en pause)')
    $btnSuivant.data('href', Routing.generate('maitre_phase1b'))
    $btnSuivant.data('phasesuivante','1b')
  }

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
