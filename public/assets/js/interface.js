'use strict';
const botao = document.getElementById('alternar-menu');
if (botao) {
    const atualizar = recolhido => {
        document.body.classList.toggle('menu-recolhido', recolhido);
        botao.setAttribute('aria-expanded', String(!recolhido));
        const rotulo = recolhido ? 'Expandir menu' : 'Recolher menu';
        botao.setAttribute('aria-label', rotulo);
        botao.title = rotulo;
    };
    try { atualizar(localStorage.getItem('fulcrum.menu.recolhido') === '1'); } catch (_) {}
    botao.addEventListener('click', () => {
        const recolhido = !document.body.classList.contains('menu-recolhido');
        atualizar(recolhido);
        try { localStorage.setItem('fulcrum.menu.recolhido', recolhido ? '1' : '0'); } catch (_) {}
    });
}

document.querySelectorAll('.filtro-tabela').forEach(campo => campo.addEventListener('input', () => {
    const termo = campo.value.toLocaleLowerCase('pt-BR');
    campo.closest('.lista-admin').querySelectorAll('tbody tr').forEach(linha => {
        linha.hidden = !linha.textContent.toLocaleLowerCase('pt-BR').includes(termo);
    });
}));

const selecao = document.getElementById('selecao-empresas');
if (selecao) {
    const marcar = estado => selecao.querySelectorAll('input[type="checkbox"]').forEach(campo => campo.checked = estado);
    document.getElementById('selecionar-todas')?.addEventListener('click', () => marcar(true));
    document.getElementById('limpar-selecao')?.addEventListener('click', () => marcar(false));
}

document.addEventListener('DOMContentLoaded',()=>{const b=document.getElementById('imprimir-relatorio');if(b)b.addEventListener('click',()=>window.print());});

// Rótulo do vencimento acompanha o modo real de parcelamento do título.
function atualizarVencimentoFinanceiro(formulario){
 const grupo=formulario.querySelector('[data-campo-vencimento]');
 if(!grupo)return;
 const rotulo=grupo.querySelector('[data-rotulo-vencimento]');
 const base=formulario.elements.vencimento;
 const modo=formulario.elements.modo?.value||'mensal';
 const quantidade=Number(formulario.elements.quantidade?.value||1);
 const datasIndividuais=modo==='datas';
 rotulo.textContent=modo==='prazos'?'Data-base':(quantidade>1?'Primeiro vencimento':'Vencimento');
 grupo.hidden=datasIndividuais;
 base.required=!datasIndividuais;
}

document.querySelectorAll('[data-campo-vencimento]').forEach(grupo=>{
 const formulario=grupo.closest('form');
 const atualizar=()=>atualizarVencimentoFinanceiro(formulario);
 formulario.elements.quantidade?.addEventListener('input',atualizar);
 formulario.elements.quantidade?.addEventListener('change',atualizar);
 formulario.elements.modo?.addEventListener('change',atualizar);
 formulario.addEventListener('reset',()=>setTimeout(atualizar,0));
 atualizar();
});

document.querySelectorAll('.gerar-previa').forEach(botao=>{
 const f=botao.closest('form'), c=f.querySelector('.previa-parcelas'), campo=f.elements.parcelas_personalizadas, modo=f.elements.modo, base=f.elements.vencimento;
 const cents=v=>{if(!/^\d{1,13}(?:[.,]\d{1,2})?$/.test(v))throw Error('Valor inválido.');const [a,b='']=v.replace(',','.').split('.');return BigInt(a)*100n+BigInt(b.padEnd(2,'0'));};
 const dec=v=>String(v/100n)+'.'+String(v%100n).padStart(2,'0');
 const date=v=>{const d=new Date(v+'T00:00:00Z');if(!/^\d{4}-\d{2}-\d{2}$/.test(v)||!Number.isFinite(+d)||d.toISOString().slice(0,10)!==v||v<'1000-01-01')throw Error('Data inválida.');return d;};
 const ajustar=()=>{base.required=modo.value!=='datas';f.elements.quantidade.required=!['datas','prazos'].includes(modo.value);f.elements.intervalo.required=modo.value==='intervalo';f.elements.prazos.required=modo.value==='prazos';campo.required=modo.value==='datas';atualizarVencimentoFinanceiro(f);};
 modo.addEventListener('change',ajustar);ajustar();
 botao.addEventListener('click',()=>{
 try{
 const total=cents(f.elements.valor.value);let linhas=[];
 if(modo.value==='datas'){linhas=campo.value.trim().split(/\r?\n/).map(l=>{const a=l.split(';');if(a.length!==2)throw Error('Informe data;valor.');date(a[0].trim());return [a[0].trim(),dec(cents(a[1].trim()))];});}
 else{
 const d=date(base.value),m=modo.value;let q=Number(f.elements.quantidade.value),pr=[];
 if(m==='prazos'){if(!/^\d{1,5}(?:\/\d{1,5})*$/.test(f.elements.prazos.value))throw Error('Prazos inválidos.');pr=f.elements.prazos.value.split('/').map(Number);q=pr.length;if(pr.some((v,i)=>v>36500||(i>0&&v<=pr[i-1])))throw Error('Prazos inválidos.');}
 const intervalo=Number(f.elements.intervalo.value);
 if(!Number.isInteger(q)||q<1||q>360||total<BigInt(q)||(m==='intervalo'&&(!Number.isInteger(intervalo)||intervalo<1||intervalo>365)))throw Error('Parcelamento inválido.');
 for(let i=0;i<q;i++){const dt=new Date(d);if(m==='mensal'){dt.setUTCDate(1);dt.setUTCMonth(dt.getUTCMonth()+i);const fim=new Date(dt);fim.setUTCMonth(fim.getUTCMonth()+1,0);dt.setUTCDate(Math.min(d.getUTCDate(),fim.getUTCDate()));}else dt.setUTCDate(dt.getUTCDate()+(m==='prazos'?pr[i]:i*(m==='semanal'?7:m==='quinzenal'?15:intervalo)));linhas.push([dt.toISOString().slice(0,10),dec(total/BigInt(q)+(BigInt(i)<total%BigInt(q)?1n:0n))]);}
 }
 if(!linhas.length||linhas.length>360)throw Error('Quantidade inválida.');
 c.replaceChildren();const tabela=document.createElement('table'),corpo=document.createElement('tbody'),aviso=document.createElement('p');tabela.append(corpo);c.append(tabela,aviso);
 const sync=()=>{try{let soma=0n;const arr=Array.from(corpo.rows).map(row=>{const [d,v]=row.querySelectorAll('input');date(d.value);const n=cents(v.value);if(n<=0n)throw Error('Valor inválido.');soma+=n;return d.value+';'+dec(n);});campo.value=arr.join('\n');modo.value='datas';ajustar();aviso.textContent='Total: R$ '+dec(soma)+(soma===cents(f.elements.valor.value)?' — conferido':' — divergente');}catch(e){campo.value='';aviso.textContent=e.message;}};
 linhas.forEach(([d,v],i)=>{const row=corpo.insertRow();row.insertCell().textContent=String(i+1);for(const [tipo,val] of [['date',d],['number',v]]){const input=document.createElement('input');input.type=tipo;input.value=val;if(tipo==='number'){input.min='0.01';input.step='0.01';}input.setAttribute('aria-label',(tipo==='date'?'Vencimento':'Valor')+' da parcela '+(i+1));input.addEventListener('input',sync);row.insertCell().append(input);}});sync();
 }catch(e){c.textContent=e.message;}
 });
});

// Ajuda contextual em janela modal nativa.
document.querySelectorAll('.ajuda-contextual').forEach(function(bloco){
 const abrir=bloco.querySelector('.ajuda-abrir'), janela=bloco.querySelector('dialog');
 if(!abrir||!janela)return;
 abrir.addEventListener('click',function(){if(!janela.open)janela.showModal();});
 janela.querySelectorAll('.janela-fechar').forEach(function(b){b.addEventListener('click',function(){janela.close();});});
 janela.addEventListener('close',function(){abrir.focus();});
});

 // Identificação transversal de campos obrigatórios, inclusive alterações dinâmicas.
 (() => {
 const seletor = 'input:not([type="hidden"]),select,textarea';
 const atualizar = () => {
   document.querySelectorAll('label').forEach(rotulo => {
     const campo = rotulo.control;
     const obrigatorio = campo && campo.matches(seletor) && campo.required && !campo.disabled;
     const marca = rotulo.querySelector(':scope > .campo-obrigatorio-marca');
     if (obrigatorio && !marca) {
       const nova = document.createElement('span');
       nova.className = 'campo-obrigatorio-marca';
       nova.setAttribute('aria-hidden','true');
       nova.textContent = '*';
       const primeiro = Array.from(rotulo.childNodes).find(n => n.nodeType === Node.TEXT_NODE && n.textContent.trim());
       if (primeiro) primeiro.after(nova);
       else if (rotulo.contains(campo)) campo.before(nova);
       else rotulo.append(nova);
     } else if (!obrigatorio && marca) marca.remove();
   });
   document.querySelectorAll('form').forEach(form => {
     const obrigatorio = Array.from(form.elements).some(c => c.matches(seletor) && c.required && !c.disabled);
     const legenda = form.querySelector(':scope > .legenda-obrigatorios');
     if (obrigatorio && !legenda) {
       const p = document.createElement('p');
       p.className = 'legenda-obrigatorios';
       const marca = document.createElement('span');
       marca.className = 'campo-obrigatorio-marca';
       marca.textContent = '*';
       p.append(marca, ' Campos de preenchimento obrigatório.');
       form.prepend(p);
     } else if (!obrigatorio && legenda) legenda.remove();
   });
 };
 document.addEventListener('invalid', e => {
   if (e.target.matches(seletor)) e.target.classList.add('campo-validacao-invalida');
 }, true);
 for (const evento of ['input','change']) document.addEventListener(evento, e => {
   if (e.target.matches(seletor) && e.target.validity.valid) e.target.classList.remove('campo-validacao-invalida');
 });
 atualizar();
 new MutationObserver(atualizar).observe(document.body,{subtree:true,childList:true,attributes:true,attributeFilter:['required','disabled','for','id']});
 })();

document.querySelectorAll('[data-janela]').forEach(b=>{
 const d=document.getElementById(b.dataset.janela);if(!d)return;
 b.addEventListener('click',()=>{if(!d.open)d.showModal();});
 d.querySelectorAll('.janela-fechar').forEach(x=>x.addEventListener('click',()=>d.close()));
 d.addEventListener('close',()=>b.focus());
});
const desenhosAcao={restaurar:'<path d="M4 12a8 8 0 1 0 3-6M4 3v9h9"/>',baixar:'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',arquivar:'<rect x="4" y="7" width="16" height="14" rx="2"/><path d="M3 3h18v4H3zm6 9h6"/>',duplicar:'<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V4H4v12h4"/>',calendario:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4m8-4v4"/>',cancelar:'<circle cx="12" cy="12" r="9"/><path d="M6 6l12 12"/>',baixa:'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m8 12 3 3 5-6"/>',estorno:'<path d="M9 5 3 11l6 6M3 11h11a6 6 0 0 1 6 6"/>',ver:'<circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/>',editar:'<path d="M4 20l4-1L20 7l-4-4L4 15z"/>',anexo:'<path d="M8 13l6-6a3 3 0 014 4l-8 8a5 5 0 01-7-7l9-9"/>'};
document.querySelectorAll('[data-icone]').forEach(a=>{
 const desenho=desenhosAcao[a.dataset.icone];if(!desenho)return;
 a.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'+desenho+'</svg>';
});
document.querySelectorAll('form').forEach(f=>{
 const arquivo=f.elements.namedItem('arquivo'),desc=f.elements.namedItem('anexo_descricao');
 if(arquivo&&desc&&arquivo.type==='file'){const sync=()=>{desc.required=arquivo.required||arquivo.files.length>0;};arquivo.addEventListener('change',sync);sync();}
});

document.querySelectorAll('[data-catalogo-contrato]').forEach(bloco=>{
 const campo=bloco.querySelector('.busca-catalogo-contrato'),botao=bloco.querySelector('.pesquisar-catalogo-contrato'),estado=bloco.querySelector('.estado-catalogo-contrato');
 const pesquisar=async()=>{
  botao.disabled=true;estado.textContent='Pesquisando...';
  try{
   const parametros=new URLSearchParams({empresa:bloco.dataset.catalogoContrato,termo:campo.value});
   const resposta=await fetch('/comercial/contratos/catalogo?'+parametros,{headers:{Accept:'application/json'},cache:'no-store'});
   if(!resposta.ok)throw Error('Não foi possível pesquisar. Confira a sessão e tente novamente.');
   const itens=await resposta.json();
   if(!Array.isArray(itens))throw Error('Resposta inválida.');
   bloco.querySelectorAll('select[name$="[servico_id]"]').forEach(select=>{
    const escolhido=select.value,anterior=select.selectedOptions[0];
    const opcoes=[new Option('Não utilizar','')];
    for(const item of itens){const opcao=new Option([item.codigo,item.nome,item.unidade].filter(Boolean).join(' / ')+' — R$ '+item.preco,String(item.id));opcao.dataset.preco=String(item.preco);opcoes.push(opcao);}
    if(escolhido&&!opcoes.some(o=>o.value===escolhido)){const opcao=new Option(anterior.textContent,escolhido);opcao.dataset.preco=anterior.dataset.preco||'';opcoes.push(opcao);}
    select.replaceChildren(...opcoes);select.value=escolhido;select.dispatchEvent(new Event('change',{bubbles:true}));
   });
   estado.textContent=itens.length+' serviço(s) encontrado(s).'+(itens.length===100?' Refine a pesquisa para outros resultados.':'');
  }catch(e){estado.textContent=e.message;}finally{botao.disabled=false;}
 };
 botao.addEventListener('click',pesquisar);
 campo.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();if(!botao.disabled)pesquisar();}});
});

document.querySelectorAll('[data-pagamentos-venda]').forEach(bloco=>{
 const form=bloco.closest('form'),emissao=form.elements.namedItem('emissao'),resumo=bloco.querySelector('[data-resumo-pagamentos]'),botao=bloco.querySelector('[data-confirmar-pagamentos]');
 const centavos=v=>{const m=/^([0-9]{1,13})(?:\.([0-9]{1,2}))?$/.exec(v);return m?BigInt(m[1])*100n+BigInt((m[2]||'').padEnd(2,'0')):null;};
 const moeda=v=>{const a=v<0n?-v:v;return (v<0n?'-':'')+'R$ '+(a/100n).toLocaleString('pt-BR')+','+String(a%100n).padStart(2,'0');};
 const total=centavos(bloco.dataset.pagamentosVenda);
 if(total===null)return;
 const atualizar=()=>{
  let soma=0n,troco=0n,validos=true,n=0;
  bloco.querySelectorAll('tbody tr').forEach(linha=>{
   const forma=linha.querySelector('select'),valor=linha.querySelector('input[name$="[valor]"]'),data=linha.querySelector('input[name$="[vencimento]"]');
   const imediato=['DINHEIRO','PIX','TRANSFERENCIA'].includes(forma.selectedOptions[0]?.dataset.modalidade);
   if(imediato)data.value=emissao.value;
   else if(data.readOnly)data.value='';
   data.readOnly=imediato;
   const entregue=linha.querySelector('input[name$="[valor_entregue]"]');
   const dinheiro=forma.selectedOptions[0]?.dataset.modalidade==='DINHEIRO';
   if(entregue){if(!dinheiro)entregue.value='';if(entregue.disabled===dinheiro)entregue.disabled=!dinheiro;}
   if(!forma.value&&!valor.value&&!data.value&&!entregue?.value)return;
   n++;const v=centavos(valor.value);
   if(!forma.value||v===null||v<=0n||!data.value||data.value<emissao.value)validos=false;
   if(v!==null)soma+=v;
   if(entregue?.value){const recebido=centavos(entregue.value);if(recebido===null||v===null||recebido<v)validos=false;else troco+=recebido-v;}
  });
  const saldo=total-soma;
  resumo.textContent='Total informado: '+moeda(soma)+' | '+(saldo<0n?'Excedente: '+moeda(-saldo):'Restante: '+moeda(saldo))+' | Troco: '+moeda(troco)+(validos?'':' | Confira os campos.');
  const bloquear=!validos||n===0||saldo!==0n||total<=0n;
  if(botao.disabled!==bloquear)botao.disabled=bloquear;
 };
 bloco.querySelectorAll('[data-pagar-restante]').forEach(b=>b.addEventListener('click',()=>{
  const alvo=b.closest('tr'),campo=alvo.querySelector('input[name$="[valor]"]');
  let restante=total;
  for(const linha of bloco.querySelectorAll('tbody tr')){
   if(linha===alvo)continue;
   const valor=linha.querySelector('input[name$="[valor]"]').value;
   if(!valor)continue;
   const n=centavos(valor);if(n===null){resumo.textContent='Confira os valores das outras linhas.';return;}restante-=n;
  }
  if(restante<=0n){resumo.textContent='Não há saldo positivo para esta linha.';return;}
  campo.value=String(restante/100n)+'.'+String(restante%100n).padStart(2,'0');atualizar();campo.focus();
 }));
 form.addEventListener('input',atualizar);form.addEventListener('change',atualizar);atualizar();
});

document.querySelectorAll('[data-pdv-codigo]').forEach(codigo=>{
 const pagamento=document.querySelector('[data-pagamentos-venda]');
 codigo.focus();
 document.addEventListener('keydown',e=>{
  if(e.repeat||e.ctrlKey||e.metaKey||e.altKey||document.querySelector('dialog[open]'))return;
  if(e.key==='F2'){e.preventDefault();codigo.focus();codigo.select();}
  if(e.key==='F4'&&pagamento){e.preventDefault();pagamento.querySelector('select[name$="[forma_id]"]')?.focus();}
 });
});

document.querySelectorAll('[data-imprimir-venda]').forEach(botao=>{
 botao.addEventListener('click',()=>{
  const comprovante=document.getElementById('comprovante-venda');
  if(!comprovante)return;
  const janela=window.open('','_blank','width=640,height=720');
  if(!janela){alert('Permita a abertura da janela de impressão.');return;}
  janela.opener=null;
  const doc=janela.document;
  doc.title='Fulcrum — Comprovante comercial';
  doc.documentElement.lang='pt-BR';
  const estilo=doc.createElement('style');
  estilo.textContent='body{font:12pt sans-serif;margin:12mm;color:#000}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:4px;border-bottom:1px solid #ccc}h2,h3{margin:8px 0}@media print{body{margin:0}}';
  const formato=document.querySelector('[data-formato-comprovante]')?.value;
  const termico=['58','80'].includes(formato);
  const copia=doc.importNode(comprovante,true);
  if(!termico)estilo.textContent+='@page{size:A4;margin:12mm}';
  if(termico){
   const largura=formato==='58'?48:70;
   estilo.textContent+='body{width:'+largura+'mm;margin:2mm auto;font:9pt monospace;overflow-wrap:anywhere}h2,h3{font-size:11pt}table,tbody,tr,td{display:block}thead{display:none}tr{border-bottom:1px dashed #555;padding:3px 0;break-inside:avoid}td{border:0;padding:1px 0}@page{margin:2mm}@media print{body{margin:0 auto}}';
   const rotulos=['Item','Qtd.','Unitário','Desconto','Total'];
   copia.querySelectorAll('tbody tr').forEach(tr=>Array.from(tr.cells).forEach((td,i)=>{td.prepend(doc.createTextNode(rotulos[i]+': '));}));
  }
  doc.head.append(estilo);
  doc.body.append(copia);
  janela.addEventListener('afterprint',()=>janela.close(),{once:true});
  janela.focus();janela.print();
 });
});

// Fulcrum UI 1.0: painéis explicitamente associados aos seus controles.
document.querySelectorAll('.ui-cadastro').forEach(bloco=>{
 const controles=Array.from(bloco.querySelectorAll('button[data-ui-painel]'));
 const painel=b=>document.getElementById(b.getAttribute('aria-controls'));
 const atualizar=(p,aberto)=>{
  p.hidden=!aberto;
  controles.filter(b=>painel(b)===p).forEach(b=>b.setAttribute('aria-expanded',String(aberto)));
 };
 controles.forEach(b=>{
  const p=painel(b);if(!p||!bloco.contains(p))return;
  atualizar(p,p.dataset.uiAberto==='true');
  b.addEventListener('click',()=>{
   const abrir=p.hidden;atualizar(p,abrir);
   if(abrir)p.querySelector('input:not([type="hidden"]):not([disabled]),select:not([disabled]),textarea:not([disabled])')?.focus();
  });
 });
 bloco.querySelectorAll('[data-ui-fechar]').forEach(b=>b.addEventListener('click',()=>{
  const p=b.closest('.ui-painel');if(!p)return;
  atualizar(p,false);controles.find(c=>painel(c)===p)?.focus();
 }));
 bloco.querySelectorAll('form[data-ui-confirmar]').forEach(f=>f.addEventListener('submit',e=>{
  if(!window.confirm(f.dataset.uiConfirmar||'Confirma esta operação?'))e.preventDefault();
 }));
});

// Pesquisa local explícita: não altera consultas nem permissões do servidor.
document.querySelectorAll('.ui-cadastro [data-ui-busca]').forEach(campo=>{
 const lista=document.getElementById(campo.getAttribute('aria-controls'));
 if(!lista||!campo.closest('.ui-cadastro').contains(lista))return;
 const normalizar=v=>v.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('pt-BR');
 const filtrar=()=>{const termo=normalizar(campo.value.trim());lista.querySelectorAll('tbody tr').forEach(linha=>{linha.hidden=!normalizar(linha.textContent).includes(termo);});};
 campo.addEventListener('input',filtrar);filtrar();
});

// Limpeza local sem perder o contexto multiempresa.
document.querySelectorAll('.ui-cadastro [data-ui-limpar]').forEach(botao=>{
 botao.addEventListener('click',()=>{
  const campo=document.getElementById(botao.getAttribute('aria-controls'));
  if(!campo||!botao.closest('.ui-cadastro').contains(campo))return;
  campo.value='';campo.dispatchEvent(new Event('input',{bubbles:true}));
 });
});

// Indicador de filtro: somente consultas explícitas e pesquisas locais não vazias.
document.querySelectorAll('.ui-cadastro').forEach(bloco=>{
 const barra=bloco.querySelector('.ui-acoes');
 if(!barra)return;
 const formularios=Array.from(bloco.querySelectorAll('.ui-filtros form[method="get"]'));
 const buscas=Array.from(bloco.querySelectorAll('[data-ui-busca]'));
 if(!formularios.length&&!buscas.length)return;
 const estado=document.createElement('span');
 estado.className='ui-filtro-estado';estado.setAttribute('role','status');estado.hidden=true;
 barra.append(estado);
 const parametros=new URLSearchParams(location.search);
 const aplicado=formularios.some(f=>{
  const painel=f.closest('.ui-filtros');
  if(!painel.id||parametros.get('_ui_filtro')!==painel.id)return false;
  return Array.from(f.elements).some(c=>{
   if(!c.name||c.disabled||['hidden','submit','button','reset'].includes(c.type))return false;
   if(['checkbox','radio'].includes(c.type)&&!c.checked)return false;
   return parametros.getAll(c.name).some(v=>v.trim()!==''&&!['todas','todos'].includes(v.toLowerCase()));
  });
 });
 if(aplicado){
  bloco.querySelectorAll('a[href]').forEach(a=>{
   if(!/^(próxim[ao]|anterior|movimentações anteriores)/i.test(a.textContent.trim()))return;
   const destino=new URL(a.href,location.href);
   if(destino.origin!==location.origin||destino.pathname!==location.pathname)return;
   const painel=formularios.find(f=>f.closest('.ui-filtros').id===parametros.get('_ui_filtro'));
   if(!painel)return;
   for(const campo of painel.elements){
    if(!campo.name||campo.name==='_ui_filtro'||campo.disabled)continue;
    if(parametros.has(campo.name)&&!destino.searchParams.has(campo.name))for(const v of parametros.getAll(campo.name))destino.searchParams.append(campo.name,v);
   }
   destino.searchParams.set('_ui_filtro',parametros.get('_ui_filtro'));a.href=destino.href;
  });
 }
 const atualizar=()=>{
  const ativo=aplicado||buscas.some(c=>c.value.trim()!=='');
  estado.hidden=!ativo;estado.textContent=ativo?'✓ Filtro aplicado!':'';
 };
 formularios.forEach(f=>f.addEventListener('submit',()=>{
  const id=f.closest('.ui-filtros').id;if(!id)return;
  let marcador=f.querySelector('input[name="_ui_filtro"]');
  if(!marcador){marcador=document.createElement('input');marcador.type='hidden';marcador.name='_ui_filtro';f.append(marcador);}
  marcador.value=id;
 }));
 buscas.forEach(c=>c.addEventListener('input',atualizar));
 atualizar();
});

/* Linhas contratuais progressivas: mantém os nomes e o limite do servidor. */
document.querySelectorAll('.contrato-formulario [data-catalogo-contrato]').forEach(bloco=>{
 const linhas=Array.from(bloco.querySelectorAll('[data-contrato-item]'));
 const adicionar=bloco.querySelector('[data-contrato-adicionar]');
 if(!adicionar||!linhas.length)return;
 const vazio=bloco.querySelector('[data-contrato-vazio]');
 const atualizar=()=>{adicionar.hidden=!linhas.some(l=>l.hidden);if(vazio)vazio.hidden=linhas.some(l=>!l.hidden);};
 const mostrar=(linha,visivel)=>{linha.hidden=!visivel;linha.querySelectorAll('input,select').forEach(c=>c.disabled=!visivel);};
 linhas.forEach((linha,i)=>{
  const remover=linha.querySelector('[data-contrato-remover]');
  const servico=linha.querySelector('select');
  mostrar(linha,!!servico.value);
  remover.hidden=false;
  remover.addEventListener('click',()=>{
   servico.value='';
   linha.querySelectorAll('input').forEach(c=>c.value=c.defaultValue);
   mostrar(linha,false);atualizar();adicionar.focus();
  });
 });
 adicionar.addEventListener('click',()=>{
  const linha=linhas.find(l=>l.hidden);if(!linha)return;
  mostrar(linha,true);atualizar();linha.querySelector('select').focus();
 });
 atualizar();
});

/* Prévia contratual em centavos; o servidor permanece autoritativo. */
document.querySelectorAll('.contrato-formulario form').forEach(form=>{
 const saida=form.querySelector('[data-contrato-total]');if(!saida)return;
 const campo=n=>form.elements.namedItem(n);
 const numero=(v,casas,max)=>{const m=new RegExp('^([0-9]{1,'+max+'})(?:\\.([0-9]{1,'+casas+'}))?$').exec(v);if(!m)throw Error('Confira os valores');return BigInt(m[1])*10n**BigInt(casas)+BigInt((m[2]||'').padEnd(casas,'0'));};
 const centavos=v=>numero(v,2,13),limite=999999999999999n;
 const moeda=v=>'R$ '+(v/100n).toLocaleString('pt-BR')+','+String(v%100n).padStart(2,'0');
 const modos=[];
 for(const tipo of ['acrescimo','desconto']){
  const reais=campo(tipo+'_global'),percentual=campo(tipo+'_percentual');if(!reais||!percentual)continue;
  const modo=document.createElement('select');modo.setAttribute('aria-label','Unidade de '+tipo);modo.add(new Option('R$','reais'));modo.add(new Option('%','percentual'));
  const rotulo=document.createElement('label');rotulo.textContent=tipo==='acrescimo'?'Tipo de acréscimo':'Tipo de desconto';rotulo.append(modo);reais.closest('label').before(rotulo);
  modos.push({modo,reais,percentual});
 }
 const atualizar=()=>{
  try{
   const linhas=Array.from(form.querySelectorAll('[data-contrato-item]'));
   const n=linhas.filter(l=>!l.hidden&&l.querySelector('select').value).length;
   for(const {modo,reais,percentual} of modos){
    modo.disabled=!n;reais.disabled=!n||modo.value!=='reais';percentual.disabled=!n||modo.value!=='percentual';
    reais.closest('label').hidden=modo.value!=='reais';percentual.closest('label').hidden=modo.value!=='percentual';
   }
   const fixo=campo('valor');fixo.disabled=!!n;fixo.required=!n;
   let subtotal=0n;
   form.querySelectorAll('[data-contrato-item-total]').forEach(el=>el.textContent='—');
   for(const linha of form.querySelectorAll('[data-contrato-item]')){
    const servico=linha.querySelector('select'),valorItem=linha.querySelector('[data-contrato-item-total]');if(valorItem)valorItem.textContent='—';if(linha.hidden||!servico.value)continue;
    const q=numero(linha.querySelector('[name$="[quantidade]"]').value,4,14);
    const p=centavos(linha.querySelector('[name$="[preco]"]').value||servico.selectedOptions[0].dataset.preco||'');
    const d=centavos(linha.querySelector('[name$="[desconto]"]').value);
    const bruto=(q*p+5000n)/10000n;if(q<=0n||d>bruto||bruto>limite)throw Error('Confira os itens');subtotal+=bruto-d;if(valorItem)valorItem.textContent=moeda(bruto-d);
   }
   if(subtotal>limite)throw Error('Subtotal fora do limite');
   const ajuste=tipo=>{const m=modos.find(x=>x.reais.name===tipo+'_global');if(!m)return 0n;if(m.modo.value==='reais')return centavos(m.reais.value);const taxa=centavos(m.percentual.value||'0');if(taxa>10000n)throw Error('Percentual inválido');return (subtotal*taxa+5000n)/10000n;};
   const bruto=n?subtotal+ajuste('acrescimo'):centavos(fixo.value);
   const total=bruto-(n?ajuste('desconto'):0n);
   if(total<=0n||bruto>limite)throw Error('Informe uma mensalidade válida');
   saida.textContent=moeda(total);
   saida.dataset.centavos=String(total);
  }catch(e){delete saida.dataset.centavos;saida.textContent='Confira os valores informados';}
 };
 form.addEventListener('input',atualizar);form.addEventListener('change',atualizar);form.addEventListener('click',e=>{if(e.target.closest('[data-contrato-remover],[data-contrato-adicionar]'))atualizar();});atualizar();
});

/* Prévia de parcelas: sem confiar em valores enviados pelo navegador. */
document.querySelectorAll('.contrato-formulario form').forEach(form=>{
 const painel=form.querySelector('[data-previa-parcelas]');if(!painel)return;
 const campo=n=>form.elements.namedItem(n);
 const plano=n=>campo('plano_parcelas['+n+']');
 const corpo=painel.querySelector('[data-linhas-parcelas]'),estado=painel.querySelector('[data-estado-parcelas]'),total=painel.querySelector('[data-total-parcelas]');
 const moeda=v=>'R$ '+(v/100n).toLocaleString('pt-BR')+','+String(v%100n).padStart(2,'0');
 let assinatura='',personalizado=false;
 const restaurar=painel.querySelector('[data-restaurar-parcelas]');
 const conferir=()=>{
  let soma=0n;try{for(const el of corpo.querySelectorAll('[data-valor-parcela]')){if(!/^\d{1,13}(?:\.\d{1,2})?$/.test(el.value))throw Error();const [a,b='']=el.value.split('.');const v=BigInt(a)*100n+BigInt(b.padEnd(2,'0'));if(v<=0n)throw Error();soma+=v;}total.textContent=moeda(soma);estado.textContent=soma===esperado?'':'O total deve permanecer '+moeda(esperado);return soma===esperado;}catch(e){estado.textContent='Confira os valores das parcelas.';return false;}
 };
 let esperado=0n;
 const lerPlano=(q=Number(plano('quantidade').value))=>{
  const intervalo=Number(plano('intervalo').value);
  const data=plano('primeiro_vencimento').value;
  const base=BigInt(form.querySelector('[data-contrato-total]').dataset.centavos||'0');
  if(!Number.isInteger(q)||q<1||q>120||plano('intervalo').value===''||!Number.isInteger(intervalo)||intervalo<0||intervalo>365||!data||base<=0n)throw Error('Informe valores, quantidade, intervalo e primeiro vencimento válidos.');
  const inicio=new Date(data+'T00:00:00Z');
  if(!Number.isFinite(inicio.getTime())||data<'1000-01-01')throw Error('Informe um primeiro vencimento válido.');
  const competencia=campo('primeira_competencia').value,fim=campo('termino').value;
  if(!fim)throw Error('Informe o término do contrato para gerar parcelas antecipadas.');
  const mes=d=>Number(d.slice(0,4))*12+Number(d.slice(5,7));
  if(!/^\d{4}-\d{2}-01$/.test(competencia)||mes(competencia)<mes(campo('inicio').value)||mes(competencia)+q-1>mes(fim))throw Error('Todas as competências das parcelas devem caber na vigência do contrato.');
  const forma=plano('forma_pagamento_id').value;
  if(!forma)throw Error('Selecione a forma de pagamento do plano.');
  const dividir=plano('modo').value==='DIVIDIR',n=BigInt(q);
  if(dividir&&base<n)throw Error('O valor é insuficiente para dividir entre as parcelas.');
  const chave=[q,intervalo,data,String(base),dividir,forma,campo('categoria_id').value,campo('centro_custo_id').value].join('|');
  return {q,intervalo,inicio,base,dividir,n,chave};
 };
 const atualizar=()=>{
  painel.hidden=campo('modalidade_cobranca').value!=='ANTECIPADA';
  if(personalizado&&painel.hidden){painel.hidden=false;estado.textContent='Confirme a restauração para mudar a modalidade.';return;}
  if(painel.hidden){corpo.replaceChildren();assinatura='';return;}
  try{
   const {q,intervalo,inicio,base,dividir,n,chave}=lerPlano();
   if(chave===assinatura){conferir();return;}
   if(personalizado){estado.textContent='Plano alterado. Restaure a prévia para aplicar os novos parâmetros.';return;}
   assinatura=chave;corpo.replaceChildren();estado.textContent='';esperado=dividir?base:base*n;
   for(let i=0;i<q;i++){
    const d=new Date(inicio);
    if(intervalo)d.setUTCDate(d.getUTCDate()+i*intervalo);
    else {d.setUTCDate(1);d.setUTCMonth(d.getUTCMonth()+i);const fim=new Date(d);fim.setUTCMonth(fim.getUTCMonth()+1,0);d.setUTCDate(Math.min(inicio.getUTCDate(),fim.getUTCDate()));}
    const v=dividir?base/n+(BigInt(i)<base%n?1n:0n):base;
    const tr=document.createElement('tr');
    const td=document.createElement('td');td.textContent=String(i+1);tr.append(td);
    const adicionar=(nome,tipo,valor)=>{const cel=document.createElement('td'),el=document.createElement('input');el.type=tipo;el.name='parcelas_contrato['+i+']['+nome+']';el.value=valor;el.setAttribute('aria-label',nome+' da parcela '+(i+1));if(tipo==='date'||nome==='valor')el.required=true;if(nome==='valor'){el.dataset.valorParcela='';el.inputMode='decimal';}if(nome==='observacao')el.maxLength=250;cel.append(el);tr.append(cel);};
    adicionar('vencimento','date',d.toISOString().slice(0,10));adicionar('valor','text',String(v/100n)+'.'+String(v%100n).padStart(2,'0'));const selecionar=(nome,origem,obrigatorio)=>{
     const cel=document.createElement('td'),el=document.createElement('select');
     el.name='parcelas_contrato['+i+']['+nome+']';el.required=obrigatorio;
     el.setAttribute('aria-label',nome+' da parcela '+(i+1));
     for(const opcao of origem.options){if(opcao.value||!obrigatorio){const copia=opcao.cloneNode(true);if(!copia.value)copia.value='0';el.append(copia);}}
     el.value=origem.value||'0';cel.append(el);tr.append(cel);
    };
    selecionar('forma_pagamento_id',plano('forma_pagamento_id'),true);
    selecionar('categoria_id',campo('categoria_id'),true);
    selecionar('centro_custo_id',campo('centro_custo_id'),false);
    adicionar('observacao','text','');
    const acao=document.createElement('td'),remover=document.createElement('button');remover.type='button';remover.hidden=i!==q-1;remover.textContent='Remover última';remover.setAttribute('aria-label','Remover parcela '+(i+1));remover.addEventListener('click',()=>alterarQuantidade(-1));acao.append(remover);tr.append(acao);
    corpo.append(tr);
   }
   conferir();
  }catch(e){
   if(!personalizado){assinatura='';corpo.replaceChildren();total.textContent='';}
   estado.textContent=e.message;
  }
 };
 const alterarQuantidade=delta=>{
  const q=Number(plano('quantidade').value)+delta;
  if(!Number.isInteger(q)||q<1||q>120)return;
  try{lerPlano(q);}catch(e){estado.textContent=e.message;return;}
  if(personalizado&&!window.confirm('Alterar a quantidade recria as parcelas e descarta personalizações. Continuar?'))return;
  personalizado=false;assinatura='';plano('quantidade').value=String(q);atualizar();
 };
 painel.querySelector('[data-adicionar-parcela]').addEventListener('click',()=>alterarQuantidade(1));
 form.addEventListener('input',e=>{if(corpo.contains(e.target)){personalizado=true;conferir();}else atualizar();});form.addEventListener('change',e=>{if(corpo.contains(e.target)){personalizado=true;conferir();}else atualizar();});restaurar.addEventListener('click',()=>{
  if(campo('modalidade_cobranca').value==='ANTECIPADA'){
   try{lerPlano();}catch(e){estado.textContent=e.message;return;}
  }
  if(personalizado&&!window.confirm('Descartar as personalizações das parcelas?'))return;
  personalizado=false;assinatura='';atualizar();
 });
 form.addEventListener('submit',e=>{
  const antecipada=campo('modalidade_cobranca').value==='ANTECIPADA';
  try{
   if(!antecipada&&corpo.children.length)throw Error('Confirme a restauração para mudar a modalidade.');
   if(antecipada){
    if(lerPlano().chave!==assinatura||!corpo.children.length)throw Error('Restaure a prévia para aplicar os novos parâmetros.');
    if(!conferir())e.preventDefault();
   }
  }catch(erro){
   e.preventDefault();painel.hidden=false;estado.textContent=erro.message;
  }
 });form.addEventListener('click',e=>{if(e.target.closest('[data-contrato-remover],[data-contrato-adicionar]'))atualizar();});atualizar();
});

// A justificativa opcional só é pertinente quando o término foi alterado.
document.querySelectorAll('[data-motivo-vigencia]').forEach(rotulo=>{
 const form=rotulo.closest('form');
 const termino=form?.querySelector('input[name="termino"]');
 if(!termino)return;
 const inicial=termino.defaultValue;
 const atualizar=()=>{rotulo.hidden=termino.value===inicial;};
 termino.addEventListener('input',atualizar);
 termino.addEventListener('change',atualizar);
 form.addEventListener('reset',()=>setTimeout(atualizar,0));
 atualizar();
});


// Campos monetários optativos: mantém o valor canônico no controle original.
document.querySelectorAll('input[type="number"][data-moeda-br]').forEach(original=>{
 const visual=document.createElement('input');
 visual.type='text';visual.inputMode='decimal';visual.autocomplete='off';
 visual.className=original.className;
 visual.setAttribute('aria-label',original.getAttribute('aria-label')||original.closest('label')?.textContent.trim()||'Valor monetário');
 visual.required=original.required;
 const formatar=valor=>{
  if(valor==='')return '';
  const partes=valor.split('.');
  return partes[0].replace(/\B(?=(\d{3})+(?!\d))/g,'.')+','+(partes[1]||'').padEnd(2,'0');
 };
 const sincronizar=()=>{
  const v=visual.value.trim();
  if(v===''){original.value='';visual.setCustomValidity(visual.required?'Informe o valor.':'');return;}
  if(!/^-?(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?$/.test(v)){
   original.value='';visual.setCustomValidity('Informe um valor como 1.234,56.');return;
  }
  original.value=v.replace(/\./g,'').replace(',','.');
  visual.setCustomValidity(original.validity.valid?'':original.validationMessage||'Valor inválido.');
 };
 visual.value=formatar(original.value);
 original.after(visual);original.hidden=true;
 original.tabIndex=-1;
 visual.addEventListener('input',()=>{sincronizar();original.dispatchEvent(new Event('input',{bubbles:true}));});
 visual.addEventListener('blur',()=>{sincronizar();if(visual.validity.valid)visual.value=formatar(original.value);});
 original.addEventListener('invalid',e=>{e.preventDefault();visual.setCustomValidity(original.validationMessage);visual.focus();});
 original.form?.addEventListener('reset',()=>setTimeout(()=>{visual.value=formatar(original.value);sincronizar();},0));
});


// Seleção coletiva de cobranças: total em centavos, sem alterar o valor do servidor.
document.querySelectorAll('[data-lote-cobrancas]').forEach(painel=>{
 const todos=painel.querySelector('[data-lote-todos]');
 const itens=[...painel.querySelectorAll('[data-lote-centavos]')];
 const atualizar=()=>{
  const marcados=itens.filter(i=>i.checked);
  const total=marcados.reduce((s,i)=>s+BigInt(i.dataset.loteCentavos),0n);
  const reais=(total/100n).toLocaleString('pt-BR');
  painel.querySelector('[data-lote-total]').textContent='R$ '+reais+','+(total%100n).toString().padStart(2,'0');
  painel.querySelector('[data-lote-quantidade]').textContent=marcados.length;
  todos.checked=itens.length>0&&marcados.length===itens.length;
  todos.indeterminate=marcados.length>0&&marcados.length<itens.length;
  todos.disabled=itens.length===0;
 };
 todos.addEventListener('change',()=>{itens.forEach(i=>i.checked=todos.checked);atualizar();});
 itens.forEach(i=>i.addEventListener('change',atualizar));
 atualizar();
});

// Seleção rápida de período; datas só são necessárias na consulta personalizada.
document.querySelectorAll('[data-periodo-financeiro]').forEach(form => {
    const seletor = form.querySelector('[name="periodo"]');
    const campos = form.querySelector('.periodo-personalizado');
    const atualizar = () => {
        const personalizado = seletor.value === 'personalizado';
        campos.hidden = !personalizado;
        campos.querySelectorAll('input').forEach(campo => { campo.disabled = !personalizado; campo.required = personalizado; });
    };
    atualizar();
    seletor.addEventListener('change', () => { atualizar(); if (seletor.value !== 'personalizado') form.requestSubmit(); });
});

// Filtros locais do seletor financeiro: não alteram empresa nem elegibilidade no servidor.
document.querySelectorAll('[data-seletor-pessoa]').forEach(bloco=>{
 const filtros=bloco.querySelector('[data-filtros-pessoa]'),busca=bloco.querySelector('[data-busca-pessoa]'),tipo=bloco.querySelector('[data-classificacao-pessoa]'),pessoa=bloco.querySelector('[name="pessoa_id"]'),resultado=bloco.querySelector('[data-resultado-pessoa]');
 const normalizar=v=>v.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('pt-BR').trim();
 const opcoes=Array.from(pessoa.options).slice(1);
 const atualizar=()=>{
  const termo=normalizar(busca.value),doc=termo.replace(/[^a-z0-9]/g,'');
  let total=0;
  opcoes.forEach(opcao=>{
   const papeis=opcao.dataset.papeis.split(' ').filter(Boolean);
   const documento=normalizar(opcao.dataset.documento).replace(/[^a-z0-9]/g,'');
   const corresponde=(!termo||normalizar(opcao.textContent).includes(termo)||(doc&&documento.includes(doc)))&&(!tipo.value||(tipo.value==='sem_classificacao'?!papeis.length:papeis.includes(tipo.value)));
   if(corresponde)total++;
   // Uma seleção já feita não é descartada pela alteração do filtro.
   opcao.hidden=!corresponde&&!opcao.selected;
   opcao.disabled=opcao.hidden;
  });
  resultado.textContent=total===0?'Nenhuma pessoa corresponde aos filtros.':total+(total===1?' pessoa encontrada.':' pessoas encontradas.');
 };
 filtros.hidden=false;
 busca.addEventListener('input',atualizar);
 tipo.addEventListener('change',atualizar);
 pessoa.addEventListener('change',atualizar);
 pessoa.form?.addEventListener('reset',()=>setTimeout(atualizar,0));
 atualizar();
});

// Categorias superiores devem pertencer à empresa e natureza do formulário.
document.querySelectorAll('[data-form-categoria]').forEach(form=>{
 const superior=form.elements.categoria_pai_id,empresa=form.elements.empresa_id,natureza=form.elements.natureza;
 if(!superior||!empresa||!natureza)return;
 const ajustar=()=>{
  for(const op of superior.options){
   if(!op.value)continue;
   op.hidden=op.disabled=op.dataset.empresa!==empresa.value||op.dataset.natureza!==natureza.value;
  }
  if(superior.selectedOptions[0]?.disabled)superior.value='';
 };
 empresa.addEventListener('change',ajustar);natureza.addEventListener('change',ajustar);ajustar();
});
