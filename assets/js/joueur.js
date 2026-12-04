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

function recuperation (data) {
  var calendrier = ['Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
  //redirige vers la fenetre de connexion si deco

  //chargement des différents indicateurs dans les différentes zones
  $('#periode').html(calendrier[data.periode])
  $('#horloge').html(data.timefinal)
  $('#infoglobale').html(data.message)
  $('#horlogehaute').html(data.heure)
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

  // actualise l'etat de l'entreprise si le jeu change de phase
  if (pauseprev != data.pause || periodeprev != data.periode || phaseprev != data.etape) {
    $.ajax({dataType: 'json', url: Routing.generate('api_etat'), success: actuEtat})
    $.ajax({dataType: 'json', url: Routing.generate('api_projets'), success: actuProjets})
  }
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
  $('#infopause').html('jusqu\'à ')
  $('#infopause').html(' en pause')
  $('#cardtimer').addClass('clignotant')
}

function chargeEtape1B () {
  $('#phase1').addClass('active')
  $('#phase2').removeClass('active')
  $('#phase3').removeClass('active')
  $('#infopause').html('Fin de la phase à ')
  $('#infopause2').html('')
  $('#cardtimer').removeClass('clignotant')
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
  $('#infopause').html('jusqu\'à ')
  $('#infopause2').html(' en pause')
  $('#cardtimer').addClass('clignotant')
}

function chargeEtape2B () {
  $('#phase2').addClass('active')
  $('#phase1').removeClass('active')
  $('#phase3').removeClass('active')
  $('#infopause').html('Fin de la phase à ')
  $('#infopause2').html('')
  $('#cardtimer').removeClass('clignotant')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'block')
  $('#saisie2b').css('display', 'block')
  $('#saisie2c').css('display', 'block')
}

function chargeEtape3 () {
  $('#phase3').addClass('active')
  $('#phase1').removeClass('active')
  $('#phase2').removeClass('active')
  $('#infopause').html('Fin de la phase à ')
  $('#infopause2').html('')
  $('#saisie1').css('display', 'none')
  $('#saisie2a').css('display', 'none')
  $('#saisie2b').css('display', 'none')
  $('#saisie2c').css('display', 'none')
  $('#cardtimer').removeClass('clignotant')
}

/******************/
/** SocketIO     **/
/******************/

socket.on('changeEtape', function (data) {
  $.ajax({dataType: 'json', url: Routing.generate('api_game'), success: recuperation})
})

socket.on('realHeure', function (data) {
  $('#horlogehaute').html(moment(data).format('LT'))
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
