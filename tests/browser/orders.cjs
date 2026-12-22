// Encomendas de ponta a ponta: um dispositivo do restaurante e um cliente ao mesmo tempo, em servidor e base de dados isolados.
const fs=require('node:fs');
const path=require('node:path');
const {spawn,spawnSync}=require('node:child_process');
const assert=require('node:assert/strict');
const {chromium}=require('playwright');
const URL_='http://127.0.0.1:8013';

async function main(){
 const root=path.resolve(__dirname,'../..');
 const artifactDir=path.join(root,'storage/framework/testing/browser');
 fs.mkdirSync(artifactDir,{recursive:true});
 const db=path.join(artifactDir,`orders-${process.pid}.sqlite`); fs.writeFileSync(db,'');
 // The order alerts live in the cache: the database store shares it between requests without touching the local site.
 const env={...process.env,APP_ENV:'local',APP_DEBUG:'false',APP_KEY:'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',APP_URL:URL_,DB_CONNECTION:'sqlite',DB_DATABASE:db,CACHE_STORE:'database',SESSION_DRIVER:'database',QUEUE_CONNECTION:'sync'};
 const run=(args)=>{const r=spawnSync('php',args,{cwd:root,env,encoding:'utf8'});if(r.status!==0)throw Error(r.stderr||r.stdout);};
 run(['artisan','migrate','--force','--no-interaction']); run(['tests/browser/orders-seed.php']);
 const server=spawn('php',['artisan','serve','--host=127.0.0.1','--port=8013','--no-reload'],{cwd:root,env,stdio:'ignore',windowsHide:true,detached:process.platform!=='win32'});
 let browser;
 try {
  for(let tries=0;tries<40;tries++){
   try{const r=await fetch(URL_+'/health');if(r.ok)break;}catch{}
   if(tries===39)throw Error('Isolated test server did not start');
   await new Promise(r=>setTimeout(r,250));
  }
  browser=await chromium.launch({executablePath:process.env.BROWSER_EXECUTABLE||(process.platform==='win32'?'C:/Program Files/Google/Chrome/Application/chrome.exe':undefined),headless:true});
  const errors=[];
  const open=async()=>{const p=await(await browser.newContext({viewport:{width:390,height:844}})).newPage();p.on('pageerror',e=>errors.push(e.message));p.on('response',r=>{if(r.status()>=500)errors.push(r.status()+' '+r.url());});return p;};
  const noOverflow=async(p,name)=>{for(const width of [320,390,768,1280]){await p.setViewportSize({width,height:844});assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,`Horizontal overflow at ${width}px on ${name}`);}await p.setViewportSize({width:390,height:844});};
  const staff=await open(), customer=await open();

  await staff.goto(URL_+'/entrar');
  await staff.getByLabel('Email',{exact:true}).fill('browser@example.test');
  await staff.getByLabel('Palavra-passe',{exact:true}).fill('Browser-test-password-123');
  await staff.getByRole('button',{name:'Entrar',exact:true}).click();
  await staff.waitForURL('**/operacao');
  await staff.goto(URL_+'/operacao/encomendas');
  await customer.goto(URL_+'/encomendar');
  assert.equal(await customer.getByRole('button',{name:'Enviar encomenda'}).count(),0,'Nobody is listening: the site must not take orders');

  await staff.getByRole('button',{name:'Ligar alertas'}).click();
  await staff.getByText('Alertas ligados',{exact:true}).waitFor();
  await staff.evaluate(()=>{window.stayed=true;});
  await staff.waitForTimeout(500);

  await customer.goto(URL_+'/encomendar');
  await customer.getByRole('button',{name:'Mais Frango no churrasco'}).click();
  await customer.getByRole('button',{name:'Mais Frango no churrasco'}).click();
  await customer.getByText('18,00 €').waitFor();
  await noOverflow(customer,'/encomendar');
  await customer.locator('.order-slots input:not([disabled])').last().check({force:true});
  await customer.getByLabel('Nome',{exact:true}).fill('Ana M.');
  await customer.getByLabel('Telefone',{exact:true}).fill('912 345 678');
  await customer.screenshot({path:path.join(artifactDir,'order-form.png'),fullPage:true});
  await customer.getByRole('button',{name:'Enviar encomenda'}).click();
  await customer.getByRole('heading',{name:'À espera de resposta'}).waitFor();
  await noOverflow(customer,'/encomenda');

  await staff.getByRole('button',{name:'Aceitar',exact:true}).waitFor({timeout:12000});
  assert.match(await staff.title(),/Nova encomenda/);
  await noOverflow(staff,'/operacao/encomendas');
  await staff.screenshot({path:path.join(artifactDir,'order-queue.png'),fullPage:true});
  for(const [button,heading] of [['Aceitar','Encomenda aceite'],['Começar a preparar','Em preparação'],['Marcar como pronta','Pronta para levantar'],['Entregue ao cliente','Encomenda levantada']]){
   await staff.getByRole('button',{name:button,exact:true}).click();
   await staff.getByRole('button',{name:button,exact:true}).waitFor({state:'detached'});
   await customer.reload();
   await customer.getByRole('heading',{name:heading}).waitFor();
  }
  assert.equal(await staff.evaluate(()=>window.stayed),true,'Answering must not reload the page, or the alarm would stop');
  assert.equal(await staff.getByText('Alertas ligados',{exact:true}).count(),1);
  await customer.screenshot({path:path.join(artifactDir,'order-status.png'),fullPage:true});
  await staff.goto(URL_+'/operacao/encomendas/horarios');
  await noOverflow(staff,'/operacao/encomendas/horarios');
  await staff.screenshot({path:path.join(artifactDir,'order-settings.png'),fullPage:true});
  assert.deepEqual(errors,[]);
  console.log('Ordering closed without listeners, order placed, alarm shown, every step answered without reloading; no horizontal overflow.');
 } finally {
  if(browser)await browser.close();
  if(server.pid && process.platform==='win32')spawnSync('taskkill',['/PID',String(server.pid),'/T','/F'],{stdio:'ignore',windowsHide:true});
  else if(server.pid)process.kill(-server.pid,'SIGTERM');
 }
}
main().catch(error=>{console.error(error.message);process.exitCode=1;});
