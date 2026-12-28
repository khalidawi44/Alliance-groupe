(function(){
"use strict";
var A=window.AGD,D=A.D;
var sn=Math.sin,cs=Math.cos,PI=Math.PI;
function seed(s){return function(){s=(s*16807)%2147483647;return (s-1)/2147483646}}
function mk(w,h){var c=document.createElement("canvas");c.width=Math.max(2,Math.round(w));c.height=Math.max(2,Math.round(h));return c}
function rgb(h){return [parseInt(h.substr(1,2),16),parseInt(h.substr(3,2),16),parseInt(h.substr(5,2),16)]}
/* ---------- bruit ---------- */
function hash(x,y,s){var h=(Math.imul(x,374761393)+Math.imul(y,668265263)+Math.imul(s,1442695041))|0;h=Math.imul(h^(h>>>13),1274126177);return ((h^(h>>>16))>>>0)/4294967295}
function vn(x,y,s){var xi=Math.floor(x),yi=Math.floor(y),xf=x-xi,yf=y-yi,u=xf*xf*(3-2*xf),v=yf*yf*(3-2*yf);
 var a=hash(xi,yi,s),b=hash(xi+1,yi,s),c=hash(xi,yi+1,s),d=hash(xi+1,yi+1,s);return a+(b-a)*u+(c-a)*v+(a-b-c+d)*u*v}
function fbm(x,y,s,o){var t=0,a=.5,f=1;for(var i=0;i<o;i++){t+=a*vn(x*f,y*f,s+i*7);f*=2.03;a*=.5}return t}
/* ---------- noeuds ---------- */
var core={id:0,label:(window.AG_CORE&&window.AG_CORE.label)||"Fabrice Doucet",sub:(window.AG_CORE&&window.AG_CORE.sub)||"Aegis",dom:"core",x:600,y:450,core:1,desc:"Conception, développement, sécurité et automatisation : un seul pilote.",why:"Tout part d'une seule personne qui conçoit, relie et vérifie.",how:"Je définis les règles, je pilote des assistants, je contrôle chaque mise en ligne.",svc:[],url:"https://alliancegroupe-inc.com"};
var nodes=[core],byLabel={},hubs={},cnt={},idx={};
A.N.forEach(function(a){cnt[a[0]]=(cnt[a[0]]||0)+1});
A.N.forEach(function(a){
 var d=D[a[0]];idx[a[0]]=idx[a[0]]||0;var k=idx[a[0]]++,n=cnt[a[0]];
 var ang=(k/n)*PI*2+(a[0].charCodeAt(0)%7)+(a[0]==="sec"?.55:0),r=a[7]?0:d.R;
 var node={id:nodes.length,label:a[1],desc:a[2],why:a[3],how:a[4],svc:a[5],url:a[6],dom:a[0],hub:!!a[7],x:d.x+cs(ang)*r,y:d.y+sn(ang)*r*.8,tx:d.x+cs(ang)*r,ty:d.y+sn(ang)*r*.8,vx:0,vy:0};
 nodes.push(node);byLabel[a[1]]=node;if(a[7])hubs[a[0]]=node});
var E=[];
function link(a,b,w,why){var P=typeof a==="string"?byLabel[a]:a,Q=typeof b==="string"?byLabel[b]:b;if(!P||!Q)return;E.push({a:P,b:Q,w:w,why:why||""})}
Object.keys(hubs).forEach(function(k){link(core,hubs[k],2,"")});
nodes.forEach(function(n){if(!n.hub&&n.dom!=="core")link(hubs[n.dom],n,1,"")});
A.X.forEach(function(p){link(p[0],p[1],.7,p[2])});
nodes.forEach(function(n){n.nb=[];n.rel=[]});
E.forEach(function(e){e.a.nb.push(e.b);e.b.nb.push(e.a);if(e.why){e.a.rel.push({n:e.b,why:e.why});e.b.rel.push({n:e.a,why:e.why})}});
/* ---------- disposition 2D puis 3D ---------- */
var W=1200,H=900,AA=555,BB=412,CX=600,CY=450;
for(var it=0;it<520;it++){
 for(var i=0;i<nodes.length;i++){var a=nodes[i];
  if(a.core){a.x=CX;a.y=CY;continue}
  a.vx*=.8;a.vy*=.8;
  if(a.tx!==undefined&&!a.hub){a.vx+=(a.tx-a.x)*.07;a.vy+=(a.ty-a.y)*.07}
  if(a.hub){a.vx+=(D[a.dom].x-a.x)*.1;a.vy+=(D[a.dom].y-a.y)*.1}
  for(var j=i+1;j<nodes.length;j++){var b=nodes[j],dx=a.x-b.x,dy=a.y-b.y,d=Math.sqrt(dx*dx+dy*dy)||1,m=a.hub||b.hub?70:44;
   if(d<m){var f=(m-d)*.06;a.vx+=dx/d*f;a.vy+=dy/d*f;if(!b.core){b.vx-=dx/d*f;b.vy-=dy/d*f}}}}
 nodes.forEach(function(a){if(a.core)return;a.x+=a.vx;a.y+=a.vy;var ex=(a.x-CX)/(AA-30),ey=(a.y-CY)/(BB-30),e=ex*ex+ey*ey;if(e>1){var s=1/Math.sqrt(e);a.x=CX+(a.x-CX)*s;a.y=CY+(a.y-CY)*s}})}
var AX=520,BY=380,CZ=330;
nodes.forEach(function(n){var X=(n.x-CX)*.94,Y=(n.y-CY)*.94,zs=Math.sqrt(Math.max(0,1-(X/AX)*(X/AX)-(Y/BY)*(Y/BY)))*CZ,sg=n.core?0:(n.hub||n.dom==="sit"?1:((n.id*7+n.dom.charCodeAt(0))%3===0?-1:1));n.X=X;n.Y=Y;n.Z=n.core?0:sg*zs*(n.hub?.55:.9)});
/* ---------- etat ---------- */
var cv=document.getElementById("c"),ctx=cv.getContext("2d"),tip=document.getElementById("tip"),panel=document.getElementById("panel");
var dpr=Math.min(window.devicePixelRatio||1,2);
var mqR=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)"),reduce=!!(mqR&&mqR.matches),paused=reduce;
var staticMode=/static/.test(location.search);if(staticMode)document.body.classList.add("static");
var yaw=staticMode?.5:-.5,pitch=staticMode?-.16:-.12,vy=0,vp=0,lastInput=-1e9,T=staticMode?3.1:0,tPrev=0;
var cw=0,ch=0,bs=1,Z=1,OX=0,OY=0,K=1,TX=0,TY=0,ZMIN=.85,ZMAX=5;
var on={},hover=null,sel=null,focus=null,tour=null,pt=new Map(),gest=null,lastTap=0;
Object.keys(D).forEach(function(k){on[k]=true});
function nodeOn(n){return n.core||on[n.dom]}
function col(n){return n.core?"#ffffff":D[n.dom].c}
function size(){var w=staticMode?cv.parentNode.clientWidth:Math.max(280,cv.parentNode.clientWidth-20),h;
 if(staticMode||w>=700)h=Math.min(w*H/W,Math.max(520,window.innerHeight-110));else h=Math.max(400,Math.min(window.innerHeight*.74,w*1.4));
 if(staticMode)h=w*H/W;
 cw=w;ch=h;cv.width=Math.round(w*dpr);cv.height=Math.round(h*dpr);cv.style.width=w+"px";cv.style.height=h+"px";
 bs=Math.min(cw/W,ch/H)*(w<700&&!staticMode?1.1:1);clampPan();buildCosmos()}
function clampPan(){var mx=cw*.55*Z,my=ch*.55*Z;OX=Math.max(-mx,Math.min(mx,OX));OY=Math.max(-my,Math.min(my,OY))}
function upd(){K=bs*Z;TX=cw/2+OX-W/2*K;TY=ch/2+OY-H/2*K}
function zoomAt(nz,sx,sy){nz=Math.max(ZMIN,Math.min(ZMAX,nz));var ko=bs*Z,kn=bs*nz;OX=sx-cw/2-(sx-cw/2-OX)*kn/ko;OY=sy-ch/2-(sy-ch/2-OY)*kn/ko;Z=nz;clampPan()}
function resetView(){Z=1;OX=0;OY=0}
/* ---------- decor galactique ---------- */
var BG=null,bgW=0,bgH=0,S=1,SP={},ST=[],SH=[],bhP=[],cons=[];
var TEMP=[[155,176,255],[190,205,255],[255,255,255],[255,244,224],[255,220,170],[255,190,140]];
function nebula(w,h,sd,pal,gain,bandOn){
 var c=mk(w,h),x=c.getContext("2d"),im=x.createImageData(w,h),d=im.data;
 for(var j=0;j<h;j++)for(var i=0;i<w;i++){
  var u=i/w*3.4,v=j/h*3.4,wx=fbm(u+5.2,v+1.3,sd,4),wy=fbm(u+8.3,v+2.8,sd+3,4),q=fbm(u+wx*1.9,v+wy*1.9,sd+9,5);
  var m=Math.max(0,q-.4)/.6;m=Math.pow(m,1.35);
  var bd=0;if(bandOn){var dist=(j/h-(.88-.74*(i/w)))/1.25;bd=Math.exp(-dist*dist/.028)}
  var al=Math.min(1,m*(.5+bd*1.1)*gain+bd*.07);
  var t=fbm(u*1.2+20,v*1.2,sd+20,3)*1.6,p0=pal[Math.min(2,Math.floor(t*1.5))],p1=pal[Math.min(2,Math.floor(t*1.5)+1)],f=(t*1.5)%1;
  var o=(j*w+i)*4;d[o]=p0[0]+(p1[0]-p0[0])*f;d[o+1]=p0[1]+(p1[1]-p0[1])*f;d[o+2]=p0[2]+(p1[2]-p0[2])*f;d[o+3]=al*255}
 x.putImageData(im,0,0);return c}
function dust(w,h,sd){var c=mk(w,h),x=c.getContext("2d"),im=x.createImageData(w,h),d=im.data;
 for(var j=0;j<h;j++)for(var i=0;i<w;i++){var u=i/w*5,v=j/h*5,q=fbm(u+fbm(u+3,v+9,sd,3)*1.5,v+fbm(u+7,v+2,sd+4,3)*1.5,sd+8,4),m=Math.max(0,q-.52)/.48,o=(j*w+i)*4;d[o]=3;d[o+1]=4;d[o+2]=12;d[o+3]=Math.min(1,m*1.5)*150}
 x.putImageData(im,0,0);return c}
function glow(g,x,y,r,c,a){var q=g.createRadialGradient(x,y,0,x,y,r);q.addColorStop(0,"rgba("+c+","+a+")");q.addColorStop(.4,"rgba("+c+","+(a*.3)+")");q.addColorStop(1,"rgba("+c+",0)");g.fillStyle=q;g.beginPath();g.arc(x,y,r,0,7);g.fill()}
function starField(g,w,h,n,r){for(var i=0;i<n;i++){var x=r()*w,y=r()*h,sz=.35+Math.pow(r(),7)*1.9,tc=TEMP[Math.floor(Math.pow(r(),1.4)*TEMP.length)],a=.25+r()*.75;
 g.fillStyle="rgba("+tc+","+a.toFixed(2)+")";g.beginPath();g.arc(x,y,sz,0,7);g.fill();
 if(sz>1.45){glow(g,x,y,sz*7,tc.join(","),.35);g.strokeStyle="rgba("+tc+",.35)";g.lineWidth=.6;g.beginPath();g.moveTo(x-sz*7,y);g.lineTo(x+sz*7,y);g.moveTo(x,y-sz*7);g.lineTo(x,y+sz*7);g.stroke()}}}
function spiral(r0){var c=mk(r0*2.6,r0*2.6),g=c.getContext("2d"),r=seed(77),m=r0*1.3;g.translate(m,m);
 glow(g,0,0,r0*1.1,"255,230,190",.55);glow(g,0,0,r0*.35,"255,250,235",.9);
 for(var i=0;i<3600;i++){var arm=i%2,t=Math.pow(r(),.7)*4.2,a=t*1.35+arm*PI,rr=(.08+t*.23)*r0*1.1,sc=(r()-.5)*(.10+t*.05)*r0;
  var x=cs(a)*rr+sc*cs(a+1.5),y=sn(a)*rr+sc*sn(a+1.5);var bl=Math.min(1,t/4);
  g.fillStyle="rgba("+(255-110*bl|0)+","+(225-50*bl|0)+","+(190+65*bl|0)+","+(.12+.45*r()).toFixed(2)+")";g.fillRect(x,y,1.2,1.2)}
 return c}
function planet(rad,kind,sd){
 var pad=kind==="gas"?rad*1.9:rad*.5,size=Math.ceil(rad*2+pad*2),c=mk(size,size),g=c.getContext("2d"),im=g.createImageData(size,size),d=im.data,m=size/2,L=[-.55,-.45,.7],ll=Math.sqrt(L[0]*L[0]+L[1]*L[1]+L[2]*L[2]);L=[L[0]/ll,L[1]/ll,L[2]/ll];
 for(var j=0;j<size;j++)for(var i=0;i<size;i++){
  var nx=(i-m)/rad,ny=(j-m)/rad,r2=nx*nx+ny*ny;if(r2>1)continue;var nz=Math.sqrt(1-r2),lon=Math.atan2(nx,nz),lat=ny,col;
  if(kind==="gas"){var b=fbm(lat*7+fbm(lon*1.5,lat*3,sd,3)*1.3,lon*.6,sd+2,3),bb=.5+.5*sn(lat*16+b*7),k=bb*.8+b*.4;
   col=[205+50*k-70*(1-bb),150+60*k-50*(1-bb),95+55*k-50*(1-bb)]}
  else{var h=fbm(lon*2.2+3,lat*2.2,sd,5),ice=Math.abs(lat)>.82?1:0;
   if(ice)col=[235,240,250];else if(h<.5)col=[28+30*h,70+60*h,140+80*h];else if(h<.58)col=[190,175,120];else col=[60+90*(h-.5),110+70*(h-.5),55+40*(h-.5)];
   var cl=fbm(lon*3+9,lat*3,sd+5,4);if(cl>.56){var a=Math.min(1,(cl-.56)*5)*.85;col=[col[0]+(250-col[0])*a,col[1]+(252-col[1])*a,col[2]+(255-col[2])*a]}}
  var dif=Math.max(0,nx*L[0]+ny*L[1]+nz*L[2]),shade=.06+Math.pow(dif,.8)*1.0,limb=.55+.45*nz,o=(j*size+i)*4,e=Math.min(1,Math.max(0,(1-Math.sqrt(r2))*rad));
  d[o]=Math.min(255,col[0]*shade*limb);d[o+1]=Math.min(255,col[1]*shade*limb);d[o+2]=Math.min(255,col[2]*shade*limb);d[o+3]=Math.min(1,e)*255}
 g.putImageData(im,0,0);
 var at=g.createRadialGradient(m,m,rad*.9,m,m,rad*1.18);var ac=kind==="gas"?"255,200,140":"120,170,255";at.addColorStop(0,"rgba("+ac+",.35)");at.addColorStop(1,"rgba("+ac+",0)");g.globalCompositeOperation="lighter";g.fillStyle=at;g.beginPath();g.arc(m,m,rad*1.18,0,7);g.fill();g.globalCompositeOperation="source-over";
 return {c:c,size:size,rad:rad,kind:kind}}
function ringSprite(rad){var w=Math.ceil(rad*4.4),h=Math.ceil(rad*1.5),c=mk(w,h),g=c.getContext("2d");g.translate(w/2,h/2);g.scale(1,.28);
 var bands=[[1.35,1.55,.5],[1.58,1.8,.78],[1.83,1.98,.35],[2.02,2.15,.6]];
 bands.forEach(function(b){g.strokeStyle="rgba(232,205,160,"+b[2]+")";g.lineWidth=(b[1]-b[0])*rad;g.beginPath();g.arc(0,0,(b[0]+b[1])/2*rad,0,7);g.stroke()});return c}
function bhSprite(R){var s=Math.ceil(R*10),c=mk(s,s),g=c.getContext("2d");g.translate(s/2,s/2);g.rotate(-.2);
 glow(g,0,0,R*4.2,"255,150,70",.3);
 function disk(front){g.save();g.beginPath();g.rect(-s,front?0:-s,s*2,s);g.clip();
  var lg=g.createLinearGradient(-R*4,0,R*4,0);lg.addColorStop(0,"rgba(255,110,40,0)");lg.addColorStop(.14,"rgba(255,140,60,.55)");lg.addColorStop(.34,"rgba(255,225,170,.95)");lg.addColorStop(.46,"rgba(255,255,255,1)");lg.addColorStop(.62,"rgba(255,190,110,.7)");lg.addColorStop(.86,"rgba(255,120,50,.35)");lg.addColorStop(1,"rgba(255,90,30,0)");
  g.shadowColor="rgba(255,170,80,.9)";g.shadowBlur=R*.6;g.fillStyle=lg;g.beginPath();g.ellipse(0,0,R*4,R*.62,0,0,7);g.fill();g.restore()}
 disk(false);
 g.shadowBlur=0;g.fillStyle="#000";g.beginPath();g.arc(0,0,R,0,7);g.fill();
 var rim=g.createRadialGradient(0,0,R*.96,0,0,R*1.5);rim.addColorStop(0,"rgba(255,235,200,.95)");rim.addColorStop(.18,"rgba(255,170,90,.5)");rim.addColorStop(1,"rgba(255,120,50,0)");g.fillStyle=rim;g.beginPath();g.arc(0,0,R*1.5,0,7);g.arc(0,0,R*.97,0,7,true);g.fill("evenodd");
 g.shadowColor="rgba(255,190,110,1)";g.shadowBlur=R*.5;g.strokeStyle="rgba(255,225,180,.85)";g.lineWidth=R*.12;g.beginPath();g.arc(0,0,R*1.28,PI*1.04,PI*1.96);g.stroke();
 g.strokeStyle="rgba(255,150,70,.45)";g.lineWidth=R*.2;g.beginPath();g.ellipse(0,-R*.1,R*2.4,R*1.38,0,PI*1.06,PI*1.94);g.stroke();
 g.shadowBlur=0;disk(true);return c}
var CONS=[
 {n:"Orion",p:[[0,0],[.95,.07],[.34,.55],[.52,.5],[.69,.46],[.14,1],[.84,.95]],l:[[0,2],[1,4],[2,3],[3,4],[2,5],[4,6]],ax:.05,ay:.4,w:.12},
 {n:"Cassiopée",p:[[0,.3],[.2,.85],[.5,.4],[.76,.9],[1,.2]],l:[[0,1],[1,2],[2,3],[3,4]],ax:.62,ay:.04,w:.13},
 {n:"Grande Ourse",p:[[0,.2],[.14,.3],[.28,.42],[.42,.55],[.64,.5],[.7,.78],[.45,.82]],l:[[0,1],[1,2],[2,3],[3,4],[4,5],[5,6],[6,3]],ax:.33,ay:.92,w:.2},
 {n:"Scorpion",p:[[0,.1],[.12,.25],[.22,.42],[.3,.6],[.4,.78],[.55,.88],[.7,.8],[.78,.62]],l:[[0,1],[1,2],[2,3],[3,4],[4,5],[5,6],[6,7]],ax:.84,ay:.42,w:.1}];
function buildCosmos(){
 S=Math.max(.55,Math.min(1.35,Math.min(cw,ch)/700));
 bgW=Math.ceil(cw*1.3);bgH=Math.ceil(ch*1.3);BG=mk(bgW,bgH);var g=BG.getContext("2d"),r=seed(2024);
 var bgr=g.createLinearGradient(0,0,bgW,bgH);bgr.addColorStop(0,"#05071a");bgr.addColorStop(.5,"#090a22");bgr.addColorStop(1,"#04050f");g.fillStyle=bgr;g.fillRect(0,0,bgW,bgH);
 var nw=Math.round(Math.min(220,bgW/4)),nh=Math.round(nw*bgH/bgW);
 g.imageSmoothingEnabled=true;g.imageSmoothingQuality="high";
 g.drawImage(nebula(nw,nh,11,[[60,40,140],[200,70,170],[60,130,220]],1.15,true),0,0,bgW,bgH);
 g.globalCompositeOperation="lighter";g.globalAlpha=.8;g.drawImage(nebula(nw,nh,31,[[240,130,60],[40,150,170],[120,60,200]],.8,false),0,0,bgW,bgH);g.globalAlpha=1;g.globalCompositeOperation="source-over";
 g.drawImage(dust(nw,nh,5),0,0,bgW,bgH);
 for(var i=0;i<2600;i++){var x=r()*bgW,ds=(r()+r()+r()-1.5)*.16,y=(.88-.74*(x/bgW)+ds)*bgH,a=.1+r()*.45;g.fillStyle="rgba(215,225,255,"+a.toFixed(2)+")";g.fillRect(x,y,r()<.12?1.6:1,r()<.12?1.6:1)}
 starField(g,bgW,bgH,Math.round(bgW*bgH/2300),r);
 var gs=spiral(Math.max(38,cw*.06));g.save();g.translate(bgW*.7,bgH*.13);g.rotate(-.45);g.scale(1,.42);g.globalAlpha=.85;g.drawImage(gs,-gs.width/2,-gs.height/2);g.restore();g.globalAlpha=1;
 /* constellations */
 var ox=(bgW-cw)/2,oy=(bgH-ch)/2;
 CONS.forEach(function(k){var w=k.w*cw,hh=w*.8,X0=ox+k.ax*cw,Y0=oy+k.ay*ch,pts=k.p.map(function(p){return [X0+p[0]*w,Y0+p[1]*hh]});
  g.strokeStyle="rgba(150,180,255,.3)";g.lineWidth=1;g.beginPath();k.l.forEach(function(e){g.moveTo(pts[e[0]][0],pts[e[0]][1]);g.lineTo(pts[e[1]][0],pts[e[1]][1])});g.stroke();
  pts.forEach(function(p,i){var rr=1.5+(i%3)*.5;glow(g,p[0],p[1],rr*6,"190,210,255",.5);g.fillStyle="#fff";g.beginPath();g.arc(p[0],p[1],rr*.8,0,7);g.fill()});
  g.fillStyle="rgba(170,195,255,.5)";g.font="italic 11px Poppins,Arial,sans-serif";g.fillText(k.n,X0,Y0+hh+16)});
 /* sprites vivants */
 SP.gas=planet(Math.round(34*S),"gas",3);SP.ring=ringSprite(Math.round(34*S));SP.earth=planet(Math.round(15*S),"rock",8);SP.moon=planet(Math.round(8*S),"rock",21);SP.bh=bhSprite(Math.round(18*S));
 var r2=seed(5);ST=[];for(var i2=0;i2<(cw<500?110:190);i2++)ST.push({x:r2(),y:r2(),z:.3+r2()*.7,p:r2()*6,s:.6+r2()*1.1});
 bhP=[];for(var i3=0;i3<110;i3++){var rr=1.5+r2()*2.5;bhP.push({r:rr,a:r2()*PI*2,w:.55/Math.pow(rr,1.5),b:.5+r2()*.5})}
 hubSpr={};Object.keys(D).forEach(function(k){var c=mk(160,160),q=c.getContext("2d"),im=q.createImageData(160,160),dd=im.data,cc=rgb(D[k].c),ss=k.charCodeAt(0)*3;
  for(var j=0;j<160;j++)for(var i=0;i<160;i++){var dx=(i-80)/80,dy=(j-80)/80,rr=Math.sqrt(dx*dx+dy*dy);if(rr>1)continue;var q2=fbm(i/28+ss,j/28,ss,4),a=Math.max(0,q2*1.5-.4)*Math.pow(1-rr,1.4),o=(j*160+i)*4;dd[o]=cc[0];dd[o+1]=cc[1];dd[o+2]=cc[2];dd[o+3]=Math.min(1,a*1.4)*255}
  q.putImageData(im,0,0);hubSpr[k]=c})}
var hubSpr={};
/* ---------- cerveau : surface lumineuse ---------- */
function srf(u,v,w){var g=1+.04*sn(5*u+3*v)*sn(4*w+2*u)+.03*sn(8*v+4*w+1),fi=Math.abs(u)<.1&&v<0?(1-Math.abs(u)/.1)*Math.min(1,-v*1.6)*.09:0;g*=1-fi;return [AX*u*g,BY*v*g,CZ*w*g]}
function nrm(u,v,w){var nx=u/AX,ny=v/BY,nz=w/CZ,l=Math.sqrt(nx*nx+ny*ny+nz*nz);return [nx/l,ny/l,nz/l]}
var P=[],nP=5200;(function(){var ga=PI*(3-Math.sqrt(5));for(var i=0;i<nP;i++){var v=1-2*(i+.5)/nP,r=Math.sqrt(1-v*v),th=ga*i,u=Math.cos(th)*r,w=Math.sin(th)*r,p=srf(u,v,w),n=nrm(u,v,w);P.push({X:p[0],Y:p[1],Z:p[2],nx:n[0],ny:n[1],nz:n[2]})}})();
var SU=[];(function(){var r=seed(11);for(var k=0;k<30;k++){var lon0=r()*6.28,lat0=(r()-.5)*1.9,span=.9+r()*1.6,ph=r()*6,amp=.1+r()*.22,pts=[];
 for(var q=0;q<=34;q++){var t=q/34,lon=lon0+t*span,lat=lat0+amp*sn(t*7+ph)+(t-.5)*.18,cl=cs(lat),u=cs(lon)*cl,v=sn(lat),w=sn(lon)*cl,p=srf(u,v,w),n=nrm(u,v,w);pts.push({X:p[0]*1.012,Y:p[1]*1.012,Z:p[2]*1.012,nx:n[0],ny:n[1],nz:n[2]})}SU.push(pts)}})();
var view={cx:W/2,cy:H/2};
function rot(X,Y,Z){var cy=cs(yaw),sy=sn(yaw),cp=cs(pitch),sp=sn(pitch),x1=X*cy+Z*sy,z1=-X*sy+Z*cy;return [x1,Y*cp-z1*sp,Y*sp+z1*cp]}
function prj(r){var f=1500/(1500-r[2])*.9;return {x:view.cx+r[0]*f,y:view.cy+r[1]*f,f:f,z:r[2]}}
function lightAt(t){var a=staticMode||paused?1.25:t*.5;return {X:cs(a)*700,Y:-250+sn(a*1.3)*170,Z:sn(a)*520+160}}
var Ls={x:0,y:0,f:1};
function drawBrain(Lr,t){
 ctx.globalCompositeOperation="lighter";
 var cc=prj(rot(0,0,0)),vg=ctx.createRadialGradient(cc.x,cc.y,40,cc.x,cc.y,580);vg.addColorStop(0,"rgba(110,140,255,.2)");vg.addColorStop(.55,"rgba(70,90,210,.08)");vg.addColorStop(1,"rgba(40,60,160,0)");ctx.fillStyle=vg;ctx.beginPath();ctx.arc(cc.x,cc.y,580,0,7);ctx.fill();
 /* nuages colores des domaines, ils tournent avec le cerveau */
 Object.keys(hubs).forEach(function(k){var h=hubs[k];if(!h.p)return;var s=D[k].R*3.4*h.p.f,a=on[k]?.38:.05;ctx.globalAlpha=a;ctx.save();ctx.translate(h.p.x,h.p.y);ctx.rotate(t*.03+k.charCodeAt(0));ctx.drawImage(hubSpr[k],-s/2,-s/2,s,s);ctx.restore()});
 ctx.globalAlpha=1;
 var minPx=1/K;
 for(var i=0;i<P.length;i++){var p=P[i],r=rot(p.X,p.Y,p.Z),n=rot(p.nx*100,p.ny*100,p.nz*100),nz=n[2]/100,
  lx=Lr[0]-r[0],ly=Lr[1]-r[1],lz=Lr[2]-r[2],ll=Math.sqrt(lx*lx+ly*ly+lz*lz)||1,d=Math.max(0,(n[0]*lx+n[1]*ly+n[2]*lz)/(100*ll)),
  front=nz>0?1:.3,rim=Math.pow(1-Math.abs(nz),2.2),a=((.16+.8*d*d)*front*(.6+.4*Math.max(0,nz))+.9*rim)*(nz>0?1:.8)*1.15;if(a<.04)continue;
  var pp=prj(r),m=Math.min(1,d*1.4);
  ctx.fillStyle="rgba("+(110+145*m+60*rim|0)+","+(140+80*m+50*rim|0)+","+(255-95*m|0)+","+Math.min(.95,a).toFixed(3)+")";
  var sz=Math.max((.8+1.05*d)*pp.f,minPx*1.15);ctx.fillRect(pp.x-sz/2,pp.y-sz/2,sz,sz)}
 ctx.lineWidth=Math.max(1.1,minPx*.9);
 SU.forEach(function(c){var prev=null;for(var q=0;q<c.length;q++){var p=c[q],r=rot(p.X,p.Y,p.Z),n=rot(p.nx*100,p.ny*100,p.nz*100),pp=prj(r);
  if(prev){var lx=Lr[0]-r[0],ly=Lr[1]-r[1],lz=Lr[2]-r[2],ll=Math.sqrt(lx*lx+ly*ly+lz*lz)||1,d=Math.max(0,(n[0]*lx+n[1]*ly+n[2]*lz)/(100*ll)),fr=n[2]>0?1:.25,a=(.14+.65*d*d)*fr;
   ctx.strokeStyle="rgba("+(120+135*d|0)+","+(150+70*d|0)+",255,"+a.toFixed(3)+")";ctx.beginPath();ctx.moveTo(prev.x,prev.y);ctx.lineTo(pp.x,pp.y);ctx.stroke()}prev=pp}});
 ctx.globalCompositeOperation="source-over"}
function curve(e){var a=e.a,b=e.b;return {A:[a.X,a.Y,a.Z],B:[b.X,b.Y,b.Z],C:[(a.X+b.X)*.5*.55+(b.Y-a.Y)*.08,(a.Y+b.Y)*.5*.55+(a.X-b.X)*.08,(a.Z+b.Z)*.5*.55]}}
E.forEach(function(e){e.c=curve(e)});
function bz(c,u,k){return (1-u)*(1-u)*c.A[k]+2*(1-u)*u*c.C[k]+u*u*c.B[k]}
/* ---------- decor : objets animes ---------- */
function par(k){var lx=(bgW-cw)/2,ly=(bgH-ch)/2;return {x:Math.max(-lx*k,Math.min(lx*k,sn(yaw*.5)*cw*.04*k+OX*.09*k)),y:Math.max(-ly*k,Math.min(ly*k,pitch*ch*.06*k+OY*.09*k))}}
var nextSh=4;
function drawCosmos(t,dt){
 ctx.setTransform(dpr,0,0,dpr,0,0);ctx.globalCompositeOperation="source-over";
 var p1=par(1),lx=(bgW-cw)/2,ly=(bgH-ch)/2;ctx.drawImage(BG,-lx+p1.x,-ly+p1.y);
 ctx.globalCompositeOperation="lighter";
 ST.forEach(function(s){var x=((s.x*cw+p1.x*s.z*2.2)%cw+cw)%cw,y=((s.y*ch+p1.y*s.z*2.2)%ch+ch)%ch,a=(.35+.65*(paused?.7:(.5+.5*sn(t*(1+s.z*2)+s.p))))*s.z;ctx.fillStyle="rgba(215,225,255,"+a.toFixed(2)+")";ctx.fillRect(x,y,s.s,s.s)});
 var p2=par(1.7);
 /* quasar */
 var qx=cw*.13+p2.x,qy=ch*.2+p2.y,al=-.62+sn(t*.12)*.07,jl=Math.min(cw,ch)*.16;
 glow(ctx,qx,qy,26*S,"200,225,255",.9);glow(ctx,qx,qy,60*S,"120,170,255",.35);
 ctx.save();ctx.translate(qx,qy);ctx.rotate(al);
 for(var sd=-1;sd<=1;sd+=2){var gr=ctx.createLinearGradient(0,0,sd*jl,0);gr.addColorStop(0,"rgba(235,245,255,.95)");gr.addColorStop(.3,"rgba(140,190,255,.5)");gr.addColorStop(1,"rgba(90,130,255,0)");ctx.fillStyle=gr;ctx.beginPath();ctx.moveTo(0,-2.2*S);ctx.lineTo(sd*jl,-8*S);ctx.lineTo(sd*jl,8*S);ctx.lineTo(0,2.2*S);ctx.closePath();ctx.fill();
  for(var kn=0;kn<3;kn++){var f=((t*.1+kn/3)%1);glow(ctx,sd*f*jl,sn(f*9+kn)*1.5*S,(9+f*9)*S,"170,210,255",.55*(1-f))}
  glow(ctx,sd*jl,0,26*S,"110,150,255",.22)}
 ctx.restore();
 /* pulsar */
 var ux=cw*.87+p2.x,uy=ch*.17+p2.y,pf=Math.pow(Math.max(0,sn(t*9)),8),ph=t*1.15;
 glow(ctx,ux,uy,(16+10*pf)*S,"210,230,255",.9);glow(ctx,ux,uy,44*S,"110,150,255",.3);
 for(var b=0;b<2;b++){var an=ph+b*PI,bl=(70+30*pf)*S,ex=ux+cs(an)*bl,ey=uy+sn(an)*bl*.55,g2=ctx.createLinearGradient(ux,uy,ex,ey);g2.addColorStop(0,"rgba(210,235,255,.75)");g2.addColorStop(1,"rgba(120,170,255,0)");
  ctx.strokeStyle=g2;ctx.lineWidth=(2.4+2*pf)*S;ctx.beginPath();ctx.moveTo(ux,uy);ctx.lineTo(ex,ey);ctx.stroke()}
 var rp=(t*.8)%1;ctx.strokeStyle="rgba(170,205,255,"+(.28*(1-rp)).toFixed(3)+")";ctx.lineWidth=1.2;ctx.beginPath();ctx.arc(ux,uy,rp*52*S,0,7);ctx.stroke();
 /* trou noir */
 var bx=cw*.1+p2.x,by=ch*.9+p2.y,R=18*S;
 ctx.globalCompositeOperation="source-over";
 ctx.save();ctx.translate(bx,by);ctx.rotate(-.2);
 bhP.forEach(function(q){q.a+=paused?0:q.w*dt*3.2});
 ctx.globalCompositeOperation="lighter";
 bhP.forEach(function(q){var s=sn(q.a);if(s>=0)return;var rr=q.r*R,x=cs(q.a)*rr,y=s*rr*.17;if(Math.abs(x)<R&&y>-R*.9)return;var d=.5+.5*cs(q.a-PI),c=q.r<2.4?"255,235,200":"255,170,90";ctx.fillStyle="rgba("+c+","+(q.b*(.25+.6*d)).toFixed(2)+")";ctx.fillRect(x,y,1.6,1.6)});
 ctx.restore();
 ctx.globalCompositeOperation="source-over";ctx.drawImage(SP.bh,bx-SP.bh.width/2,by-SP.bh.height/2);
 ctx.save();ctx.translate(bx,by);ctx.rotate(-.2);ctx.globalCompositeOperation="lighter";
 bhP.forEach(function(q){var s=sn(q.a);if(s<0)return;var rr=q.r*R,x=cs(q.a)*rr,y=s*rr*.17,d=.5+.5*cs(q.a-PI),c=q.r<2.4?"255,240,210":"255,170,90";ctx.fillStyle="rgba("+c+","+(q.b*(.3+.7*d)).toFixed(2)+")";ctx.fillRect(x,y,1.8,1.8)});
 ctx.restore();
 /* planete geante a anneaux */
 ctx.globalCompositeOperation="source-over";
 var gx=cw*.87+p2.x,gy=ch*.76+p2.y;
 ctx.save();ctx.translate(gx,gy);ctx.rotate(-.35);ctx.drawImage(SP.ring,-SP.ring.width/2,-SP.ring.height/2);ctx.drawImage(SP.gas.c,-SP.gas.size/2,-SP.gas.size/2);
 ctx.beginPath();ctx.rect(-SP.ring.width,0,SP.ring.width*2,SP.ring.height);ctx.clip();ctx.drawImage(SP.ring,-SP.ring.width/2,-SP.ring.height/2);ctx.restore();
 /* planete bleue et sa lune */
 var ex2=cw*.7+p2.x,ey2=ch*.9+p2.y;ctx.drawImage(SP.earth.c,ex2-SP.earth.size/2,ey2-SP.earth.size/2);
 var ma=t*.22,mx=ex2+cs(ma)*36*S,my=ey2+sn(ma)*9*S;ctx.drawImage(SP.moon.c,mx-SP.moon.size/2,my-SP.moon.size/2);
 /* etoile filante */
 if(!paused&&!staticMode){nextSh-=dt;if(nextSh<=0){nextSh=5+Math.random()*7;var sy=Math.random()*ch*.5,sdir=Math.random()<.5?1:-1;SH.push({x:sdir>0?-40:cw+40,y:sy,vx:sdir*(520+Math.random()*300),vy:160+Math.random()*120,l:0})}}
 ctx.globalCompositeOperation="lighter";
 SH=SH.filter(function(s){s.l+=dt;s.x+=s.vx*dt;s.y+=s.vy*dt;if(s.x<-80||s.x>cw+80||s.y>ch+40)return false;var g3=ctx.createLinearGradient(s.x,s.y,s.x-s.vx*.12,s.y-s.vy*.12);g3.addColorStop(0,"rgba(255,255,255,.95)");g3.addColorStop(1,"rgba(160,190,255,0)");ctx.strokeStyle=g3;ctx.lineWidth=1.6;ctx.beginPath();ctx.moveTo(s.x,s.y);ctx.lineTo(s.x-s.vx*.12,s.y-s.vy*.12);ctx.stroke();return true});
 ctx.globalCompositeOperation="source-over"}
/* ---------- fiche detaillee ---------- */
function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}
function svcCls(t){return t==="gratuit"?"free":(t==="interne"?"own":"paid")}
function relBtn(n,why){return '<li><button type="button" data-id="'+n.id+'"><b><i style="background:'+col(n)+'"></i>'+esc(n.label)+'</b>'+(why?'<span>'+esc(why)+'</span>':'')+'</button></li>'}
function openPanel(n){
 var c=col(n);panel.style.setProperty("--c",c);
 var h='<button class="x" type="button" aria-label="Fermer la fiche">&times;</button><h2>'+esc(n.label)+'</h2><div class="dom">'+(n.core?"Point de départ":esc(D[n.dom].n)+(n.hub?" · domaine":""))+"</div>";
 if(tour){h+='<div class="tour" style="margin:0 0 10px;padding-top:8px"><b style="color:#f2c14e">Étape '+(tour.i+1)+" sur "+A.T.length+"</b><p>"+esc(A.T[tour.i][1])+'</p><div class="row"><button type="button" data-t="prev">Précédent</button><button type="button" class="p" data-t="next">'+(tour.i>=A.T.length-1?"Terminer":"Suivant")+'</button></div></div>'}
 h+="<p>"+esc(n.desc)+"</p>";
 if(n.why)h+="<h3>Pourquoi</h3><p>"+esc(n.why)+"</p>";
 if(n.how)h+="<h3>Comment ça marche</h3><p>"+esc(n.how)+"</p>";
 if(n.svc&&n.svc.length)h+='<h3>Services utilisés</h3><div class="svc">'+n.svc.map(function(s){return '<span class="'+svcCls(s[1])+'">'+esc(s[0])+" · "+esc(s[1])+"</span>"}).join("")+"</div>";
 if(n.hub||n.core){var inn=nodes.filter(function(m){return n.core?m.hub:(m.dom===n.dom&&!m.hub)});h+='<h3>'+(n.core?"Les domaines":"Contient")+'</h3><ul class="rel">'+inn.map(function(m){return relBtn(m,"")}).join("")+"</ul>"}
 var rl=n.rel.filter(function(r){return true});
 if(rl.length)h+='<h3>Relié à</h3><ul class="rel">'+rl.map(function(r){return relBtn(r.n,r.why)}).join("")+"</ul>";
 if(!n.hub&&!n.core&&hubs[n.dom])h+='<h3>Domaine</h3><ul class="rel">'+relBtn(hubs[n.dom],"")+"</ul>";
 if(n.url)h+='<a class="see" href="'+esc(n.url)+'" target="_blank" rel="noopener">Voir en vrai &rarr;</a>';
 panel.innerHTML=h;panel.classList.add("open");panel.scrollTop=0}
function closePanel(){sel=null;tour=null;panel.classList.remove("open");refreshTourBtn()}
panel.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;
 if(b.classList.contains("x")){closePanel();return}
 if(b.dataset.t){tourMove(b.dataset.t);return}
 if(b.dataset.id){var n=nodes[+b.dataset.id];if(!nodeOn(n)){on[n.dom]=true;refreshLegend()}selectNode(n)}});
function selectNode(n){sel=n;hover=null;showTip(null);openPanel(n);startFocus(n);lastInput=performance.now()}
function wrapA(d){return ((d+PI)%(2*PI)+2*PI)%(2*PI)-PI}
function startFocus(n){var r=Math.sqrt(n.X*n.X+n.Z*n.Z);focus={yaw:yaw+wrapA((n.core?yaw:Math.atan2(-n.X,n.Z))-yaw),pitch:Math.max(-1.1,Math.min(1.1,n.core?0:Math.atan2(n.Y,r))),z:Math.max(Z,cw<700?1.7:1.45),n:n,t:0};vy=vp=0}
function tourStart(){Object.keys(on).forEach(function(k){on[k]=true});refreshLegend();tour={i:0};selectNode(byLabel[A.T[0][0]]);refreshTourBtn()}
function tourMove(w){if(!tour)return;if(w==="quit"){closePanel();return}
 var i=tour.i+(w==="next"?1:-1);if(i<0)return;if(i>=A.T.length){closePanel();return}tour.i=i;selectNode(byLabel[A.T[i][0]])}
/* ---------- legende ---------- */
var lg=document.getElementById("legend"),emptyEl=document.getElementById("empty"),tourBtn;
function refreshLegend(){var any=false;[].forEach.call(lg.querySelectorAll("[data-k]"),function(b){var v=!!on[b.dataset.k];if(v)any=true;b.setAttribute("aria-pressed",v?"true":"false")});emptyEl.style.display=any?"none":"block";
 if(sel&&!nodeOn(sel))closePanel()}
function refreshTourBtn(){if(tourBtn){tourBtn.setAttribute("aria-pressed",tour?"true":"false")}}
(function(){var k,b;
 tourBtn=document.createElement("button");tourBtn.type="button";tourBtn.className="chip go";tourBtn.setAttribute("aria-pressed","false");tourBtn.innerHTML="&#9654; Parcours d'un client";tourBtn.onclick=function(){if(tour)closePanel();else tourStart()};lg.appendChild(tourBtn);
 Object.keys(D).forEach(function(k){b=document.createElement("button");b.type="button";b.className="chip";b.dataset.k=k;b.style.setProperty("--c",D[k].c);b.innerHTML="<i></i>"+D[k].n;b.onclick=function(){on[k]=!on[k];refreshLegend()};lg.appendChild(b)});
 [["Tout afficher",true],["Tout masquer",false]].forEach(function(a){b=document.createElement("button");b.type="button";b.className="chip all";b.textContent=a[0];b.onclick=function(){Object.keys(on).forEach(function(x){on[x]=a[1]});refreshLegend()};lg.appendChild(b)});
 refreshLegend()})();
/* version texte */
(function(){var h="";Object.keys(D).forEach(function(k){h+="<h3>"+esc(D[k].n)+"</h3><ul>";nodes.filter(function(n){return n.dom===k}).forEach(function(n){h+="<li><b>"+esc(n.label)+"</b> : "+esc(n.desc)+(n.svc&&n.svc.length?" Services : "+n.svc.map(function(s){return esc(s[0])+" ("+esc(s[1])+")"}).join(", ")+".":"")+(n.url?' <a href="'+esc(n.url)+'">Voir</a>':"")+"</li>"});h+="</ul>"});document.getElementById("list").innerHTML=h})();
/* ---------- image ---------- */
var sf=0;
function frame(now){
 if(staticMode){if(sf>5)return;sf++}
 requestAnimationFrame(frame);if(!staticMode&&(!vis||document.hidden))return;
 var dt=Math.min(.05,(now-tPrev)/1000||0);tPrev=now;
 if(!paused&&!staticMode)T+=dt;
 var idle=(now-lastInput)>3200&&!pt.size&&!hover;
 if(focus){focus.t+=dt;var f=Math.min(1,dt*4.2);yaw+=wrapA(focus.yaw-yaw)*f;pitch+=(focus.pitch-pitch)*f;Z+=(focus.z-Z)*Math.min(1,dt*3.5);
  var n=focus.n;if(n.p){var sx=TX+n.p.x*K,sy=TY+n.p.y*K,tx=(cw>700&&panel.classList.contains("open"))?(cw-380)/2:cw/2,ty=cw<=700?ch*.3:ch/2;OX+=(tx-sx)*Math.min(1,dt*5);OY+=(ty-sy)*Math.min(1,dt*5);clampPan()}
  if(focus.t>1.9)focus=null}
 else if(!pt.size&&!staticMode){yaw+=vy*dt;pitch=Math.max(-1.25,Math.min(1.25,pitch+vp*dt));var ex=Math.exp(-2.8*dt);vy*=ex;vp*=ex;
  if(idle&&!paused&&!sel){vy+=(.13-vy)*Math.min(1,dt*.7);pitch+=(-.12+sn(T*.3)*.12-pitch)*Math.min(1,dt*.5)}}
 upd();drawCosmos(T,dt);
 ctx.setTransform(dpr*K,0,0,dpr*K,dpr*TX,dpr*TY);
 var Lw=lightAt(T),Lr=rot(Lw.X,Lw.Y,Lw.Z);Ls=prj(Lr);
 nodes.forEach(function(n){n.r=rot(n.X,n.Y,n.Z);n.p=prj(n.r)});
 drawBrain(Lr,T);
 var boost=Math.max(1,.5/K),act=hover||sel;
 function dimE(e){if(!(nodeOn(e.a)&&nodeOn(e.b)))return 2;if(act)return (e.a===act||e.b===act)?0:1;return 0}
 ctx.globalCompositeOperation="lighter";
 E.forEach(function(e){var dm=dimE(e);if(dm===2)return;var c=e.c,rC=rot(c.C[0],c.C[1],c.C[2]),pa=e.a.p,pb=e.b.p,pc=prj(rC),dep=(e.a.r[2]+e.b.r[2])*.5,dn=Math.max(.12,Math.min(1,(dep+CZ)/(2*CZ)+.15)),
  gr=ctx.createLinearGradient(pa.x,pa.y,pb.x,pb.y),c1=rgb(col(e.a)),c2=rgb(col(e.b)),al=(dm?.03:(act?.9:(.16+.2*e.w/2)))*(.55+.6*dn);
  gr.addColorStop(0,"rgba("+c1+","+al+")");gr.addColorStop(1,"rgba("+c2+","+al+")");ctx.strokeStyle=gr;ctx.lineWidth=Math.max((e.w>1?2.1:(e.w<1?1:1.4))*pa.f*(act&&!dm?1.7:1),1.1/K);ctx.beginPath();ctx.moveTo(pa.x,pa.y);ctx.quadraticCurveTo(pc.x,pc.y,pb.x,pb.y);ctx.stroke()});
 if(!paused){
  if(pulses.length<60&&Math.random()<.7){var e=E[Math.floor(Math.random()*E.length)];if(nodeOn(e.a)&&nodeOn(e.b))pulses.push({e:e,p:0,s:.0035+Math.random()*.007,r:Math.random()<.5})}
  pulses=pulses.filter(function(q){q.p+=q.s*(dt*60||1);return q.p<1&&nodeOn(q.e.a)&&nodeOn(q.e.b)});
  pulses.forEach(function(q){var e=q.e,u=q.r?1-q.p:q.p,c=e.c,r=rot(bz(c,u,0),bz(c,u,1),bz(c,u,2)),pp=prj(r),cc=q.r?e.b:e.a,dm=dimE(e),k=rgb(col(cc)),R=9*pp.f*boost,g=ctx.createRadialGradient(pp.x,pp.y,0,pp.x,pp.y,R);
   g.addColorStop(0,"rgba(255,255,255,"+(dm?.1:.95)+")");g.addColorStop(.25,"rgba("+k+","+(dm?.05:.7)+")");g.addColorStop(1,"rgba("+k+",0)");ctx.fillStyle=g;ctx.beginPath();ctx.arc(pp.x,pp.y,R,0,7);ctx.fill()});
  if(Math.random()<.02){var hk=Object.keys(hubs),hh=hubs[hk[Math.floor(Math.random()*hk.length)]];if(nodeOn(hh))ripples.push({n:hh,p:0})}}
 ripples=ripples.filter(function(q){q.p+=paused?0:dt*.5;return q.p<1});
 ripples.forEach(function(q){var pp=q.n.p,c=rgb(col(q.n));ctx.strokeStyle="rgba("+c+","+(.5*(1-q.p))+")";ctx.lineWidth=2/Math.min(1,K*2);ctx.beginPath();ctx.arc(pp.x,pp.y,(14+q.p*90)*pp.f,0,7);ctx.stroke()});
 ctx.globalCompositeOperation="source-over";
 var order=nodes.slice().sort(function(a,b){return a.r[2]-b.r[2]});
 order.forEach(function(n){var off=!nodeOn(n),c=col(n),k=rgb(c),dim=false;if(act&&!off)dim=!(n===act||act.nb.indexOf(n)>-1);
  var dn=Math.max(.28,Math.min(1,(n.r[2]+CZ)/(2*CZ)+.2)),pp=n.p,rad=(n.core?19:(n.hub?11:5.6))*pp.f*boost;
  if(off){ctx.globalAlpha=.1;ctx.fillStyle=c;ctx.beginPath();ctx.arc(pp.x,pp.y,rad*.5,0,7);ctx.fill();ctx.globalAlpha=1;return}
  var dl=Math.hypot(n.r[0]-Lr[0],n.r[1]-Lr[1],n.r[2]-Lr[2]),lit=Math.max(0,1-dl/820);
  ctx.globalAlpha=dim?.14:dn;ctx.globalCompositeOperation="lighter";
  var gl=rad*(n.core?4.2:(n.hub?3.4:3)),pul=paused?1:(1+.12*sn(T*2.2+n.id)),gg=ctx.createRadialGradient(pp.x,pp.y,0,pp.x,pp.y,gl*pul);
  gg.addColorStop(0,"rgba("+k+","+(.55+.4*lit)+")");gg.addColorStop(.35,"rgba("+k+",.18)");gg.addColorStop(1,"rgba("+k+",0)");ctx.fillStyle=gg;ctx.beginPath();ctx.arc(pp.x,pp.y,gl*pul,0,7);ctx.fill();
  ctx.globalCompositeOperation="source-over";
  var hx=Ls.x-pp.x,hy=Ls.y-pp.y,hl=Math.hypot(hx,hy)||1,ox=hx/hl*rad*.42,oy=hy/hl*rad*.42,sg=ctx.createRadialGradient(pp.x+ox,pp.y+oy,rad*.05,pp.x,pp.y,rad*1.05);
  sg.addColorStop(0,"rgba(255,255,255,.95)");sg.addColorStop(.28,"rgba("+k+",1)");sg.addColorStop(1,"rgba("+(k[0]*.38|0)+","+(k[1]*.38|0)+","+(k[2]*.38|0)+",1)");ctx.fillStyle=sg;ctx.beginPath();ctx.arc(pp.x,pp.y,rad,0,7);ctx.fill();
  if(n.core||n.hub){ctx.fillStyle="rgba(7,11,24,.9)";ctx.beginPath();ctx.arc(pp.x,pp.y,rad*.42,0,7);ctx.fill();ctx.strokeStyle="rgba(255,255,255,.35)";ctx.lineWidth=1/K;ctx.beginPath();ctx.arc(pp.x,pp.y,rad*.42,0,7);ctx.stroke()}
  if(n===sel){ctx.strokeStyle="rgba(255,255,255,"+(.6+.3*sn(T*5)).toFixed(2)+")";ctx.lineWidth=2/Math.min(1.5,K*1.5);ctx.beginPath();ctx.arc(pp.x,pp.y,rad*(2.1+.2*sn(T*5)),0,7);ctx.stroke()}
  ctx.globalAlpha=1});
 /* etiquettes en espace ecran */
 ctx.setTransform(dpr,0,0,dpr,0,0);
 var drawn=[{x:0,y:0,w:78,h:200}],lab=order.slice().reverse().sort(function(a,b){return (a.core?0:(a.hub?1:2))-(b.core?0:(b.hub?1:2))}),
  fCore=cw<500?15:18,fHub=cw<500?12.5:14,fLeaf=cw<500?11:11.5,M=6;
 lab.forEach(function(n){if(!nodeOn(n))return;var dim=false;if(act)dim=!(n===act||act.nb.indexOf(n)>-1);
  var isNb=act&&(n===act||act.nb.indexOf(n)>-1),isAct=n===act,front=n.r[2]>CZ*.05||n.dom==="sit";if(!(n.core||n.hub||isNb||front))return;
  var sx=TX+n.p.x*K,sy=TY+n.p.y*K;if(sx<-20||sx>cw+20||sy<-20||sy>ch+20)return;
  var dn=Math.max(.4,Math.min(1,(n.r[2]+CZ)/(2*CZ)+.25)),c=col(n),rad=Math.max((n.core?19:(n.hub?11:5.6))*n.p.f*boost*K,n.core?9:(n.hub?6:3.5)),big=n===sel;
  ctx.font=(n.core?"700 "+fCore:(n.hub||big?"600 "+(big?fHub:fHub):"400 "+fLeaf))+"px Poppins,Segoe UI,Arial,sans-serif";
  var tw=ctx.measureText(n.label).width,lx,ly,al;
  if(n.core||n.hub){al="center";lx=sx;ly=sy+rad+(n.core?20:16)}else{var hb=hubs[n.dom],hx=TX+hb.p.x*K,dx=sx-hx;al=dx>=0?"left":"right";lx=sx+(dx>=0?rad+6:-rad-6);ly=sy+4}
  var x0=al==="left"?lx:(al==="right"?lx-tw:lx-tw/2);if(x0<M){lx+=M-x0;x0=M}else if(x0+tw>cw-M){lx-=x0+tw-(cw-M);x0=cw-M-tw}
  if(ly<fLeaf+M)ly=fLeaf+M;if(ly>ch-M-4)ly=ch-M-4;
  var r0={x:x0-3,y:ly-fLeaf-1,w:tw+6,h:fLeaf+7};
  function hit(){for(var q=0;q<drawn.length;q++){var o=drawn[q];if(r0.x<o.x+o.w&&r0.x+r0.w>o.x&&r0.y<o.y+o.h&&r0.y+r0.h>o.y)return true}return false}
  if(!isAct&&!n.core&&!n.hub){if(hit())return}else if(n.hub){var tr=0;while(hit()&&tr<4){ly+=fHub+4;r0.y+=fHub+4;tr++}if(tr>=4&&hit())return}
  drawn.push(r0);
  ctx.globalAlpha=dim?.2:(isNb||n.hub||n.core?1:dn);ctx.lineWidth=4;ctx.lineJoin="round";ctx.strokeStyle="rgba(4,6,15,.95)";ctx.textAlign="left";ctx.strokeText(n.label,x0,ly);ctx.fillStyle=n.core?"#fff":(n.hub||big?c:"#e3eaff");ctx.fillText(n.label,x0,ly);
  if(n.core){ctx.font="400 12.5px Poppins,Arial,sans-serif";var sw=ctx.measureText(core.sub).width;ctx.fillStyle="#b4c0e2";ctx.fillText(core.sub,Math.max(M,Math.min(cw-M-sw,sx-sw/2)),ly+17);drawn.push({x:sx-60,y:ly+4,w:120,h:18})}
  ctx.globalAlpha=1});
 var vg2=ctx.createRadialGradient(cw/2,ch/2,Math.min(cw,ch)*.45,cw/2,ch/2,Math.max(cw,ch)*.64);vg2.addColorStop(0,"rgba(0,0,0,0)");vg2.addColorStop(1,"rgba(2,3,10,.55)");ctx.fillStyle=vg2;ctx.fillRect(0,0,cw,ch)}
var pulses=[],ripples=[],vis=true;
if("IntersectionObserver" in window)new IntersectionObserver(function(e){vis=e[0].isIntersecting}).observe(cv);
/* ---------- interaction ---------- */
function rel(e){var r=cv.getBoundingClientRect();return {x:e.clientX-r.left,y:e.clientY-r.top}}
function pick(sx,sy){var best=null,bd=1e9;nodes.forEach(function(n){if(!n.p||!nodeOn(n))return;var nx=TX+n.p.x*K,ny=TY+n.p.y*K,d=Math.hypot(nx-sx,ny-sy),r=Math.max(n.core?26:(n.hub?22:17),(n.core?19:(n.hub?11:5.6))*n.p.f*K*Math.max(1,.5/K)+8),sc=d-n.r[2]*.03;if(d<r&&sc<bd){bd=sc;best=n}});return best}
function showTip(n,sx,sy){hover=n;if(!n){tip.style.opacity=0;return}var c=col(n);tip.style.setProperty("--c",c);
 tip.innerHTML="<b>"+esc(n.label)+"</b>"+(n.dom==="core"?"":'<span style="color:'+c+';font-size:11.5px">'+esc(D[n.dom].n)+"</span><br>")+esc(n.desc)+'<br><span style="color:#8f9cc4;font-size:11.5px">Cliquez pour la fiche</span>';
 var tw=Math.min(260,cw-12),x=sx+14,y=sy+14;tip.style.maxWidth=tw+"px";if(x>cw-tw-4)x=Math.max(4,sx-tw-14);if(x<4)x=4;if(y>ch-130)y=Math.max(4,sy-120);tip.style.left=(x+10)+"px";tip.style.top=y+"px";tip.style.opacity=1}
function two(){var a=Array.from(pt.values());return a.length>=2?{cx:(a[0].x+a[1].x)/2,cy:(a[0].y+a[1].y)/2,d:Math.hypot(a[0].x-a[1].x,a[0].y-a[1].y)}:null}
function Rpx(){return 400*K}
cv.addEventListener("pointerdown",function(e){var p=rel(e);pt.set(e.pointerId,p);lastInput=performance.now();focus=null;try{cv.setPointerCapture(e.pointerId)}catch(x){}
 if(pt.size===1){gest={mode:"rot",x:p.x,y:p.y,moved:0,t:performance.now()};vy=vp=0}
 else if(pt.size===2){var t2=two();gest={mode:"zoom",d:t2.d,cx:t2.cx,cy:t2.cy,z0:Z,moved:99};showTip(null)}});
cv.addEventListener("pointermove",function(e){var p=rel(e);
 if(!pt.has(e.pointerId)){if(e.pointerType==="mouse"){var n=pick(p.x,p.y);if(n!==sel||!sel)showTip(n,p.x,p.y);cv.style.cursor=n?"pointer":"grab"}return}
 pt.set(e.pointerId,p);lastInput=performance.now();
 if(gest&&gest.mode==="rot"&&pt.size===1){var now=performance.now(),dtm=Math.max(.008,(now-gest.t)/1000),dx=p.x-gest.x,dy=p.y-gest.y,R=Rpx();gest.moved+=Math.abs(dx)+Math.abs(dy);gest.x=p.x;gest.y=p.y;gest.t=now;
  yaw+=dx/R;pitch=Math.max(-1.25,Math.min(1.25,pitch-dy/R));vy=Math.max(-7,Math.min(7,vy*.6+(dx/R/dtm)*.4));vp=Math.max(-7,Math.min(7,vp*.6+(-dy/R/dtm)*.4));if(gest.moved>6)showTip(null)}
 else if(gest&&pt.size>=2){var t2=two();if(t2&&gest.d>0){zoomAt(gest.z0*t2.d/gest.d,t2.cx,t2.cy);OX+=t2.cx-gest.cx;OY+=t2.cy-gest.cy;gest.cx=t2.cx;gest.cy=t2.cy;clampPan()}}});
function endPt(e){var p=pt.get(e.pointerId);pt.delete(e.pointerId);var now=performance.now();lastInput=now;
 if(gest&&gest.mode==="rot"&&pt.size===0){
  if(gest.moved<7&&p){var n=pick(p.x,p.y);if(n){selectNode(n)}else{if(now-lastTap<320){if(Z>1.4)resetView();else zoomAt(2.2,p.x,p.y)}else if(sel)closePanel()}lastTap=now;vy=vp=0}
  else if(now-gest.t>90){vy=vp=0}}
 if(pt.size<2&&gest&&gest.mode==="zoom"){var lf=Array.from(pt.values())[0];gest=lf?{mode:"pan",x:lf.x,y:lf.y,moved:99,t:now}:null;vy=vp=0}
 if(pt.size===0)gest=null}
cv.addEventListener("pointerup",endPt);cv.addEventListener("pointercancel",endPt);
cv.addEventListener("pointerleave",function(e){if(e.pointerType==="mouse"&&!pt.size)showTip(null)});
cv.addEventListener("wheel",function(e){if(!(e.ctrlKey||e.metaKey))return;e.preventDefault();var p=rel(e);zoomAt(Z*Math.exp(-e.deltaY*.0022),p.x,p.y);lastInput=performance.now()},{passive:false});
cv.addEventListener("dblclick",function(e){if(e.pointerType==="touch")return;var p=rel(e);if(Z>1.4)resetView();else zoomAt(2.2,p.x,p.y)});
document.getElementById("zin").onclick=function(){zoomAt(Z*1.35,cw/2,ch/2)};
document.getElementById("zout").onclick=function(){zoomAt(Z/1.35,cw/2,ch/2)};
document.getElementById("zrst").onclick=function(){resetView();focus=null};
var pb=document.getElementById("pause");
function setPaused(v){paused=v;pb.setAttribute("aria-pressed",v?"true":"false");pb.setAttribute("aria-label",v?"Relancer l'animation":"Mettre l'animation en pause");pb.innerHTML=v?"&#9654;":"&#10074;&#10074;"}
pb.onclick=function(){setPaused(!paused)};setPaused(paused);
if(mqR&&mqR.addEventListener)mqR.addEventListener("change",function(e){if(e.matches)setPaused(true)});
cv.addEventListener("keydown",function(e){var k=e.key,h=true;
 if(k==="ArrowLeft")yaw-=.12;else if(k==="ArrowRight")yaw+=.12;else if(k==="ArrowUp")pitch=Math.min(1.25,pitch+.08);else if(k==="ArrowDown")pitch=Math.max(-1.25,pitch-.08);
 else if(k==="+"||k==="=")zoomAt(Z*1.25,cw/2,ch/2);else if(k==="-"||k==="_")zoomAt(Z/1.25,cw/2,ch/2);else if(k==="0")resetView();else if(k===" ")setPaused(!paused);else if(k==="Escape"){closePanel();showTip(null)}else h=false;
 if(h){e.preventDefault();lastInput=performance.now()}});
document.addEventListener("keydown",function(e){if(e.key==="Escape"&&sel)closePanel()});
size();window.addEventListener("resize",size);window.addEventListener("resize",function(){if(staticMode&&sf>5){sf=0;requestAnimationFrame(frame)}});window.addEventListener("orientationchange",function(){setTimeout(size,200)});
window.__ag={nodes:nodes,pos:function(n){return {x:TX+n.p.x*K,y:TY+n.p.y*K}},state:function(){return {Z:Z,sel:sel&&sel.label,tour:tour&&tour.i,on:JSON.parse(JSON.stringify(on))}}};
requestAnimationFrame(frame);
})();
