const fs = require('node:fs'), path = require('node:path'), assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require(process.env.PPN_PLAYWRIGHT || '/home/byron/.npm/_npx/a1722018f28f9df2/node_modules/playwright-core');
const origin='https://portare.up.railway.app';
const out=process.env.PPN_EVIDENCE || path.join(__dirname,'../evidence');
fs.mkdirSync(out,{recursive:true});
const mode=process.env.PPN_BASELINE==='1'?'baseline':'installed';
const device=process.env.PPN_DEVICE||'desktop';assert.ok(['desktop','phone'].includes(device));
const rows=[],errors=[];
const exclusions=['/','/contact-us-live-edge-design/','/product/portare-chair-dolly/'];
function save(){fs.writeFileSync(path.join(out,mode+'-'+device+'.json'),JSON.stringify({rows,errors},null,2));}
async function go(p,url){const response=await p.goto(url,{waitUntil:'load',timeout:60000});assert.equal(response.status(),200,url);await p.waitForTimeout(650);}
function related(){return [...document.querySelectorAll('main h1,main h2,main h3,main h4,main p,main span')].find(e=>/^related\s+products$/i.test(e.textContent.trim()));}
(async()=>{
 const b=await chromium.launch({executablePath:process.env.PPN_CHROMIUM||execFileSync('which',['chromium'],{encoding:'utf8'}).trim(),headless:true});
 try{
  const p=await b.newPage({viewport:device==='phone'?{width:390,height:844}:{width:1366,height:900},isMobile:device==='phone',hasTouch:device==='phone'});
  p.on('pageerror',e=>{errors.push({url:p.url(),message:e.message,stack:e.stack});save();});
  await go(p,origin);
  const items=await p.evaluate(()=>{const a=[...document.querySelectorAll('header [data-device="desktop"] a')].find(a=>a.textContent.trim()==='Products');return [...a.closest('li').querySelectorAll(':scope > ul > li > a')].map(a=>({title:a.textContent.trim(),url:a.href}));});
  assert.equal(items.length,9);assert.ok(items[6].url.endsWith('/product/theportarechair/'));
  assert.deepEqual(items.map(i=>i.title),['Dining Tables','Buffet Tables / Action Stations','Custom Activation Stations','Meeting Place','Cocktail Tables','Drink Service','Chairs','Transport & Storage','Accessories']);
  for(let i=0;i<items.length;i++){
   const item=items[i];await go(p,item.url);
   if(mode==='baseline') {rows.push({case:item.title,url:p.url(),related:await p.evaluate(related)});save();continue;}
   assert.equal(await p.locator('main .ppn-navigation').count(),1,item.title+' nav count');
   const nav=p.locator('main .ppn-navigation');await nav.evaluate(e=>e.scrollIntoView({block:'center'}));await p.waitForTimeout(750);
   const state=await nav.evaluate(n=>{const r=n.getBoundingClientRect(),a=[...n.querySelectorAll('a')];const heading=[...document.querySelectorAll('main h1,main h2,main h3,main h4,main p,main span')].find(e=>/^related\s+products$/i.test(e.textContent.trim()));const sec=heading&&(heading.closest('section')||heading.closest('.related.products')||heading);return {placement:n.dataset.placement,rect:r.toJSON(),mainEnd:n===document.querySelector('main').lastElementChild,beforeRelated:!!sec&&n.nextElementSibling===sec&&r.bottom<=sec.getBoundingClientRect().top+1,width:innerWidth,overflow:document.documentElement.scrollWidth,links:a.map(e=>{const r=e.getBoundingClientRect();const hit=document.elementFromPoint(r.x+r.width/2,r.y+r.height/2);return {href:e.href,text:e.innerText,rect:r.toJSON(),hit:!!hit&&e.contains(hit),color:getComputedStyle(e).color,background:getComputedStyle(e).backgroundColor};})};});
   assert.equal(state.links[0].href,items[(i+8)%9].url,item.title+' previous');
   assert.equal(state.links[1].href,items[(i+1)%9].url,item.title+' next');
   assert.ok(state.links[0].text.includes('Previous Product')&&state.links[1].text.includes('Next Product'));
   assert.ok(Math.abs(state.links[0].rect.top-state.links[1].rect.top)<1,'side by side');
   assert.ok(state.links.every(l=>l.rect.height>=44&&l.rect.x>=0&&l.rect.right<=state.width+1&&l.hit),'touch target/hit-testing '+JSON.stringify(state));
   assert.ok(state.placement==='before-related'?state.beforeRelated:state.mainEnd,'placement');
   assert.ok(state.links.every(l=>l.color==='rgb(255, 255, 255)'&&['rgb(36, 36, 36)','rgb(69, 69, 69)'].includes(l.background)),'computed appearance '+JSON.stringify(state.links));
   await nav.locator('a').first().focus();assert.equal(await nav.locator('a').first().evaluate(e=>e===document.activeElement),true);
   if([0,2,6,8].includes(i))await p.screenshot({path:path.join(out,device+'-'+i+'.png')});
   rows.push({case:'layout '+item.title,...state});save();
   await Promise.all([p.waitForURL(items[(i+1)%9].url),nav.locator('.ppn-next').click()]);await p.waitForLoadState('load');assert.equal(p.url(),items[(i+1)%9].url);rows.push({case:'click next '+item.title,url:p.url()});save();
   const previous=p.locator('main .ppn-previous');await previous.waitFor();await previous.evaluate(e=>e.scrollIntoView({block:'center'}));await p.waitForTimeout(750);
   await Promise.all([p.waitForURL(item.url),previous.click()]);await p.waitForLoadState('load');assert.equal(p.url(),item.url);rows.push({case:'click previous back to '+item.title,url:p.url()});save();
  }
  for(const url of exclusions){await go(p,origin+url);assert.equal(await p.locator('.ppn-navigation,#ppn-template,script[src*="portare-product-navigation"]').count(),0,'excluded '+url);rows.push({case:'excluded '+url});save();}
  assert.equal(rows.length,mode==='baseline'?12:30);
  if(mode==='installed'){
   const baseline=JSON.parse(fs.readFileSync(path.join(out,'baseline-'+device+'.json')));
   const signatures=new Set(baseline.errors.map(e=>e.message+'\n'+e.stack));
   const unexpected=errors.filter(e=>!signatures.has(e.message+'\n'+e.stack));
   assert.equal(unexpected.length,0,JSON.stringify(unexpected));
  }
  console.log(`PASS ${mode} ${device}: ${rows.length} cases; ${errors.length} independently recorded baseline exceptions; no new exceptions.`);
 }finally{save();await b.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
