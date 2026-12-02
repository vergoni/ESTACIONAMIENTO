(() => {
'use strict';
const start=()=>{
 if(document.querySelector('.oni-dust'))return;
 const canvas=document.createElement('canvas'); canvas.className='oni-dust'; canvas.setAttribute('aria-hidden','true'); document.body.prepend(canvas);
 const ctx=canvas.getContext('2d'); if(!ctx){canvas.remove();return;}
 const reduced=matchMedia('(prefers-reduced-motion: reduce)'); let w=0,h=0,points=[],frame=0,last=0;
 function resize(){w=innerWidth;h=innerHeight;const d=Math.min(devicePixelRatio||1,1.5);canvas.width=Math.round(w*d);canvas.height=Math.round(h*d);ctx.setTransform(d,0,0,d,0,0);points=Array.from({length:Math.min(145,Math.max(55,Math.round(w*h/10500)))},()=>({x:Math.random()*w,y:Math.random()*h,r:.8+Math.random()*1.8,a:.32+Math.random()*.58,v:4+Math.random()*12,p:Math.random()*6.28}));}
 function draw(t,dt){ctx.clearRect(0,0,w,h);for(const p of points){p.y-=p.v*dt;p.x+=Math.sin(t/3500+p.p)*3*dt;if(p.y<-4){p.y=h+4;p.x=Math.random()*w;}if(p.x< -4)p.x=w+4;if(p.x>w+4)p.x=-4;ctx.fillStyle=`rgba(255,255,255,${p.a*(.8+.2*Math.sin(t/1800+p.p))})`;ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);ctx.fill(); if(p.r>1.8){ctx.fillStyle=`rgba(255,255,255,${p.a*.12})`;ctx.beginPath();ctx.arc(p.x,p.y,p.r*2.3,0,Math.PI*2);ctx.fill();}}}
 function tick(t){if(document.hidden||reduced.matches){frame=0;return;}if(t-last>=32){draw(t,Math.min(.06,(t-last)/1000));last=t;}frame=requestAnimationFrame(tick);}
 function sync(){if(frame)cancelAnimationFrame(frame);frame=0;last=performance.now();draw(last,0);if(!document.hidden&&!reduced.matches)frame=requestAnimationFrame(tick);}
 resize();sync();addEventListener('resize',()=>{resize();sync();});document.addEventListener('visibilitychange',sync);reduced.addEventListener('change',sync);
};if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();