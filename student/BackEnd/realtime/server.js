const WebSocket = require('ws');

const port = process.env.PORT || 8080;
const wss = new WebSocket.Server({ port });

const clients = new Map(); // map client -> {userId, room}

console.log('Realtime server starting on port', port);

wss.on('connection', function connection(ws, req) {
  ws.isAlive = true;
  ws.on('pong', () => { ws.isAlive = true; });

  ws.on('message', function incoming(message) {
    let parsed = {};
    try{ parsed = JSON.parse(message); }catch(e){ return; }
    const {type, payload} = parsed;
    if(type === 'identify'){ // {userId}
      clients.set(ws, {userId: payload.userId, room: null});
      // notify presence
      broadcast({type:'presence', payload:{userId:payload.userId, status:'online'}});
      return;
    }
    if(type === 'join'){ // {room}
      const meta = clients.get(ws) || {}; meta.room = payload.room; clients.set(ws, meta); return;
    }
    // signaling for WebRTC: forward to other clients in same room
    if(type === 'signal'){
      const meta = clients.get(ws) || {};
      const out = {type:'signal', payload:{from: meta.userId || null, data: payload.data}};
      // send to all other clients in same room
      wss.clients.forEach(c=>{
        if(c !== ws && c.readyState === WebSocket.OPEN){
          const mMeta = clients.get(c) || {};
          if(mMeta.room && meta.room && mMeta.room === meta.room) c.send(JSON.stringify(out));
        }
      });
      return;
    }
    if(type === 'message'){ // chat message, broadcast to room
      const meta = clients.get(ws) || {};
      const out = {type:'message', payload:{from:meta.userId || 'anon', room:meta.room, text:payload.text, ts:Date.now()}};
      // broadcast to clients in same room
      wss.clients.forEach(c=>{
        if(c.readyState === WebSocket.OPEN){
          const mMeta = clients.get(c) || {};
          if(mMeta.room && mMeta.room === meta.room) c.send(JSON.stringify(out));
        }
      });
      return;
    }
  });

  ws.on('close', ()=>{
    const meta = clients.get(ws);
    if(meta && meta.userId) broadcast({type:'presence', payload:{userId:meta.userId, status:'offline'}});
    clients.delete(ws);
  });
});

function broadcast(msg){
  const str = JSON.stringify(msg);
  wss.clients.forEach(c=>{ if(c.readyState === WebSocket.OPEN) c.send(str); });
}

// health ping
setInterval(()=>{
  wss.clients.forEach(ws=>{ if(ws.isAlive===false) return ws.terminate(); ws.isAlive=false; ws.ping(()=>{}); });
}, 30000);
