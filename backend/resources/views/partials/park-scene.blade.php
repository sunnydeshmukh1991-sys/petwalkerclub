@verbatim

<style>
.scene{position:relative;border:4px solid var(--line);border-radius:32px;overflow:hidden;aspect-ratio:4/3;background:linear-gradient(var(--bg2),var(--bg));box-shadow:10px 10px 0 var(--line);cursor:pointer;--sky:var(--bg);--sky2:var(--bg2);--hill:#5bbf6a;--hill2:#3f9e55;--path:#f2b36b;--sun:#fff3c2;--card:var(--card)}
[data-theme=dark] .scene{--hill:#2f6f4a;--hill2:#235a3b;--path:#8a5a35;--sun:#f4efd0}
.scene svg{position:absolute;inset:0;width:100%;height:100%}
.loop{animation:slide linear infinite}.far{animation-duration:40s}.mid{animation-duration:18s}.near{animation-duration:7s}
.cloud{animation:drift 30s linear infinite}
.bob{animation:bob .5s ease-in-out infinite alternate}
.legA{transform-box:fill-box;transform-origin:top center;animation:step .5s ease-in-out infinite alternate}
.legB{transform-box:fill-box;transform-origin:top center;animation:step .5s ease-in-out infinite alternate-reverse}
.tail{transform-box:fill-box;transform-origin:left bottom;animation:wag .25s ease-in-out infinite alternate}
.sunr{transform-box:fill-box;transform-origin:center;animation:spin 24s linear infinite}
.paw{position:absolute;width:28px;height:28px;pointer-events:none;animation:fade 1.6s forwards;color:#ff5a36}
.woof{position:absolute;font:700 22px Fredoka,sans-serif;background:var(--card);border:3px solid var(--line);border-radius:16px;padding:2px 12px;pointer-events:none;animation:rise 1.2s forwards}
@keyframes drift{from{transform:translateX(110%)}to{transform:translateX(-60%)}}
@keyframes bob{to{transform:translateY(-4px)}}
@keyframes step{from{transform:rotate(-22deg)}to{transform:rotate(22deg)}}
@keyframes wag{from{transform:rotate(-25deg)}to{transform:rotate(25deg)}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes fade{0%{transform:scale(.3);opacity:0}20%{transform:scale(1);opacity:1}100%{opacity:0}}
@keyframes rise{from{transform:translateY(0) scale(.6);opacity:0}25%{transform:translateY(-10px) scale(1);opacity:1}to{transform:translateY(-50px);opacity:0}}
</style>
<div class="scene" id="scene" aria-label="Animated park scene: a walker strolls with three dogs">
    <svg viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <g class="sunr" transform="translate(640 110)"><circle r="56" fill="var(--sun)"/><g stroke="var(--sun)" stroke-width="8" stroke-linecap="round">
        <line x1="0" y1="-74" x2="0" y2="-92"/><line x1="0" y1="74" x2="0" y2="92"/><line x1="-74" y1="0" x2="-92" y2="0"/><line x1="74" y1="0" x2="92" y2="0"/>
        <line x1="52" y1="52" x2="65" y2="65"/><line x1="-52" y1="-52" x2="-65" y2="-65"/><line x1="52" y1="-52" x2="65" y2="-65"/><line x1="-52" y1="52" x2="-65" y2="65"/></g></g>
      <g class="cloud"><g fill="#fff" opacity=".9"><ellipse cx="200" cy="90" rx="60" ry="24"/><ellipse cx="240" cy="74" rx="40" ry="28"/><ellipse cx="520" cy="170" rx="50" ry="18"/><ellipse cx="550" cy="158" rx="30" ry="20"/></g></g>
      <g class="loop far" id="far"></g>
      <g class="loop mid" id="mid"></g>
      <rect y="470" width="800" height="130" fill="var(--hill2)"/>
      <rect y="490" width="800" height="54" fill="var(--path)"/>
      <g class="loop near" id="near"></g>

      <!-- walker -->
      <g transform="translate(470 300)">
        <g class="bob">
          <g class="legA"><rect x="-12" y="110" width="14" height="80" rx="7" fill="#1d1a2f"/><rect x="-16" y="184" width="26" height="12" rx="6" fill="#ff5a36"/></g>
          <g class="legB"><rect x="0" y="110" width="14" height="80" rx="7" fill="#33305a"/><rect x="-2" y="184" width="26" height="12" rx="6" fill="#ff5a36"/></g>
          <rect x="-26" y="30" width="52" height="88" rx="22" fill="#ff5a36" stroke="#1d1a2f" stroke-width="4"/>
          <circle cx="0" cy="0" r="26" fill="#f6c39a" stroke="#1d1a2f" stroke-width="4"/>
          <path d="M-27 -4 Q-24 -32 0 -32 Q26 -32 28 -6 Q12 -18 -27 -4Z" fill="#1d1a2f"/>
          <circle cx="10" cy="2" r="3" fill="#1d1a2f"/><path d="M2 12 Q8 17 14 12" stroke="#1d1a2f" stroke-width="3" fill="none" stroke-linecap="round"/>
          <path d="M-20 50 Q-50 80 -70 92" stroke="#f6c39a" stroke-width="13" stroke-linecap="round" fill="none"/>
        </g>
      </g>
      <g id="dogs"></g>
    </svg>
  </div>
<script>

{
const $=s=>document.querySelector(s), NS='http://www.w3.org/2000/svg';
// title letters pop in


// looping scenery: two copies side by side
const tree=x=>`<g transform="translate(${x} 0)"><rect x="-7" y="380" width="14" height="100" fill="#6b4226"/><circle cy="360" r="46" fill="var(--hill2)"/><circle cx="-24" cy="388" r="30" fill="var(--hill2)"/><circle cx="26" cy="384" r="32" fill="var(--hill)"/></g>`;
const hills=o=>`<path d="M${o} 420 Q${o+150} 300 ${o+300} 400 T${o+600} 390 T${o+800} 420 V600 H${o}Z" fill="var(--hill)" opacity=".55"/>`;
const near=o=>[60,250,420,610].map(x=>`<g transform="translate(${o+x} 548)"><circle r="7" fill="#fff"/><circle r="3" fill="#ff5a36"/></g><rect x="${o+x+60}" y="555" width="40" height="8" rx="4" fill="var(--hill)"/>`).join('');
$('#far').innerHTML=hills(0)+hills(800);
$('#mid').innerHTML=[100,330,560,760].map(x=>tree(x)+tree(x+800)).join('');
$('#near').innerHTML=near(0)+near(800);

// dogs
const dogs=[
 {x:300,y:440,s:1,c:'#c8863f',e:'#7a4b1c',n:'Biscuit'},
 {x:170,y:458,s:.8,c:'#f4efe6',e:'#1d1a2f',n:'Luna'},
 {x:60,y:470,s:.65,c:'#3b3350',e:'#1d1a2f',n:'Pepper'}];
const dog=d=>`<g class="dog" data-n="${d.n}" transform="translate(${d.x} ${d.y}) scale(${d.s})" style="cursor:pointer">
 <g class="bob" style="animation-delay:${d.s*.3}s">
  <g class="legA"><rect x="-38" y="10" width="12" height="36" rx="6" fill="${d.e}"/><rect x="22" y="10" width="12" height="36" rx="6" fill="${d.e}"/></g>
  <g class="legB"><rect x="-24" y="10" width="12" height="36" rx="6" fill="${d.c}" stroke="#1d1a2f" stroke-width="3"/><rect x="36" y="10" width="12" height="36" rx="6" fill="${d.c}" stroke="#1d1a2f" stroke-width="3"/></g>
  <path class="tail" d="M-48 -18 Q-74 -40 -66 -62" stroke="${d.c}" stroke-width="10" stroke-linecap="round" fill="none"/>
  <ellipse cx="0" cy="-6" rx="56" ry="30" fill="${d.c}" stroke="#1d1a2f" stroke-width="4"/>
  <rect x="34" y="-38" width="12" height="14" rx="4" fill="#ff5a36"/>
  <circle cx="64" cy="-44" r="26" fill="${d.c}" stroke="#1d1a2f" stroke-width="4"/>
  <ellipse cx="86" cy="-36" rx="14" ry="10" fill="${d.c}" stroke="#1d1a2f" stroke-width="4"/>
  <circle cx="98" cy="-40" r="5" fill="#1d1a2f"/>
  <circle cx="70" cy="-52" r="4" fill="#1d1a2f"/>
  <path d="M50 -66 Q40 -40 52 -30" fill="${d.e}" stroke="#1d1a2f" stroke-width="3"/>
  <path d="M90 -30 Q92 -18 84 -16" fill="#ff7b9c" stroke="#1d1a2f" stroke-width="2"/>
 </g></g>`;
$('#dogs').innerHTML=dogs.map(d=>`<path d="M400 392 Q${(400+d.x)/2} ${d.y-20} ${d.x+40*d.s} ${d.y-31*d.s}" stroke="#1d1a2f" stroke-width="3" fill="none"/>`).join('')+dogs.map(dog).join('');

// tap: paw prints or woof
const scene=$('#scene');
const pawSVG='<svg viewBox="0 0 40 40"><g fill="currentColor"><ellipse cx="20" cy="26" rx="8" ry="7"/><circle cx="10" cy="16" r="4"/><circle cx="16" cy="9" r="4"/><circle cx="24" cy="9" r="4"/><circle cx="30" cy="16" r="4"/></g></svg>';
const say=['Woof!','Walk?','Hi!','Treat?','Arf!'];
scene.addEventListener('click',e=>{
  const r=scene.getBoundingClientRect(), x=e.clientX-r.left, y=e.clientY-r.top;
  const d=e.target.closest('.dog'), el=document.createElement('div');
  if(d){el.className='woof';el.textContent=d.dataset.n+': '+say[Math.random()*say.length|0];el.style.left=Math.max(4,x-60)+'px';el.style.top=(y-50)+'px';}
  else{el.className='paw';el.innerHTML=pawSVG;el.style.left=(x-14)+'px';el.style.top=(y-14)+'px';el.style.transform=`rotate(${Math.random()*60-30}deg)`;}
  scene.appendChild(el);setTimeout(()=>el.remove(),1700);
});

}
</script>
@endverbatim
