import io from 'socket.io-client'

const socket = io('https://wwc.davidannebicque.ovh:8080?toto=toto');
const Routing = require('./Routing');
const calendrier = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
const btnHeure = $('#btn-heure')

$(document).on('click','#btn-suivant', function(){
  $('#maitre-body').empty().load($(this).data('href'));
  //envoi du changement de phase
  const etape = $(this).data('phasesuivante')
  $.ajax({
      type: 'POST',
      data: {
        heure: btnHeure.val(),
        etape: etape
      },
      url: Routing.generate('api_maitre_update_fin_phase'),
      success: function()
      {
        socket.emit('changeEtape', {etape: etape});
      }
  })
  //socket.emit('changeHeure', {heure:btnHeure.val()});

  var $btnPrecedent =  $('#btn-precedent');
  if ($(this).data('phasesuivante') === '1b') {
    //Je suis sur la phase 1B
    console.log('phasesuivante 1b')
    $(this).data('href', Routing.generate('maitre_phase2a'))
    $(this).data('phasesuivante', '2a')
    $('#btn-titre').empty().append('Phase 1B. "propositions" des joueurs (joueurs en play), fin indiqué pour : ' + btnHeure.val())
    $btnPrecedent.show();
    $btnPrecedent.data('href', Routing.generate('maitre_phase1a'))
    $btnPrecedent.data('phaseprecedente','1a')

  } else if ($(this).data('phasesuivante') === '2a') {
    console.log('phasesuivante 2A')

    //Je suis sur la phase 2A
    $(this).data('href', Routing.generate('maitre_phase2b'))
    $(this).data('phasesuivante', '2b')
    $('#btn-titre').empty().append('Phase 2A. "Résultats de la consultation" (joueurs en pause), fin indiqué pour : ' + btnHeure.val())

    $btnPrecedent.data('href', Routing.generate('maitre_phase1b'))
    $btnPrecedent.data('phaseprecedente','1b')
    $btnPrecedent.show();
  } else if ($(this).data('phasesuivante') === '2b') {

    //Je suis sur la phase 2B
    $(this).data('href', Routing.generate('maitre_phase3'))
    $(this).data('phasesuivante', '3')
    $('#btn-titre').empty().append('Phase 2B. "Affectation des ressources" (joueurs en play), fin indiqué pour : ' + btnHeure.val())
    $btnPrecedent.data('href', Routing.generate('maitre_phase2a'))
    $btnPrecedent.data('phaseprecedente','2a')
    $btnPrecedent.show();
  } else if ($(this).data('phasesuivante') == 3) {

    //Je suis sur la phase 3
    $(this).data('href', Routing.generate('maitre_phase1a'))
    $(this).data('phasesuivante', '1a')
    $('#btn-titre').empty().append('Phase 3. "Résultats de la période" (joueurs en play), fin indiqué pour : ' + btnHeure.val())
    $btnPrecedent.hide();
  } else if ($(this).data('phasesuivante') === '1a') {
    //Je suis sur la phase 1A
   //
    $(this).data('phasesuivante', '1b')
    $('#btn-titre').empty().append('Phase 1A. Création de "l\'appel d\'offre". (joueurs en pause)')
    $(this).data('href', Routing.generate('maitre_phase1b'))
    $btnPrecedent.hide()
  }

  $.ajax({dataType: 'json', url: Routing.generate('api_game_maitre'), success: function(data){
    console.log(data)
      $('#btn-periode').html(calendrier[data.periode])
    }})
})

$(document).on('click','#btn-precedent', function(){
  $('#maitre-body').empty().load($(this).data('href'));
  var $btnSuivant = $('#btn-suivant');
  //envoi du changement de phase
  socket.emit('changeEtape', {etape:$(this).data('phaseprecedente')});
  if ($(this).data('phaseprecedente') === '1b') {
    //Je suis sur la phase 1B
    $(this).data('href', Routing.generate('maitre_phase1a'))
    $(this).data('phaseprecedente', '1a')
    $('#btn-titre').empty().append('Phase 1B. "propositions" des joueurs (joueurs en play), fin indiqué pour : ' + btnHeure.val())
    $btnSuivant.data('href', Routing.generate('maitre_phase2a'))
    $btnSuivant.data('phasesuivante','2a')
  } else if ($(this).data('phaseprecedente') === '2a') {
    //Je suis sur la phase 2A
    $(this).data('href', Routing.generate('maitre_phase1b'))
    $(this).data('phaseprecedente', '1b')
    $('#btn-titre').empty().append('Phase 2A. "Résultats de la consultation" (joueurs en pause), fin indiqué pour : ' + btnHeure.val())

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
