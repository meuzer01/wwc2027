//var http = require('http');
var https = require('https');
var fs = require('fs');

// Loading the index file . html displayed to the client
//var server = http.createServer(function(req, res) {
//});

const options = {
  cert: fs.readFileSync('/etc/letsencrypt/live/wwc.davidannebicque.ovh/fullchain.pem'),
  key: fs.readFileSync('/etc/letsencrypt/live/wwc.davidannebicque.ovh/privkey.pem')
};

 var server = https.createServer(options, (req, res) => {})


// Loading socket.io
var io = require('socket.io').listen(server);
let maitre

// When a client connects, we note it in the console
io.sockets.on('connection', function (socket) {
  const referer = socket.handshake.headers.referer
  if (referer.indexOf('maitre') > 0) {
    maitre = socket.id
  }

  console.log('A client is connected!')
  socket.on('changeEtape', function (data) {
    console.log(data)
    socket.broadcast.emit('changeEtape', data);
  });

  socket.on('changeHeure', function (data) {
    socket.broadcast.emit('changeHeure', data);
  });

  socket.on('setAffectationOffre', function (data) {
    socket.to(maitre).emit('setAffectationOffre', data);
  });

  socket.on('setRepondOffre', function (data) {
    socket.to(maitre).emit('setRepondOffre', data);
  })

  socket.on('setAffectationProposition', function (data) {
    socket.to(maitre).emit('setAffectationProposition', data);
  });

  socket.on('setAffectationGenerale', function (data) {
    socket.to(maitre).emit('setAffectationGenerale', data);
  });

  setInterval(function(){
    socket.broadcast.emit('realHeure', Date.now());
  }, 5000);

});

server.listen(8080);
