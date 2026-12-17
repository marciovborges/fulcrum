'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');

const fonte=fs.readFileSync(path.join(__dirname,'../public/assets/js/interface.js'),'utf8');
const inicio=fonte.indexOf('// Rótulo do vencimento acompanha');
const fim=fonte.indexOf("document.querySelectorAll('.gerar-previa')",inicio);
assert.ok(inicio>=0&&fim>inicio,'Controle de vencimento ausente');

function controle(value){
 const eventos={};
 return {value,addEventListener(nome,fn){(eventos[nome]??=[]).push(fn);},emitir(nome){(eventos[nome]??[]).forEach(fn=>fn());}};
}
function montar(quantidade,modo){
 const rotulo={textContent:''};
 const formulario=controle('');
 formulario.elements={quantidade:controle(String(quantidade)),vencimento:{value:'2026-12-20',required:true}};
 if(modo!==null)formulario.elements.modo=controle(modo);
 const grupo={hidden:false,querySelector:()=>rotulo,closest:()=>formulario};
 formulario.querySelector=()=>grupo;
 return {formulario,grupo,rotulo};
}
const novo=montar(1,'mensal'),reparcelar=montar(2,'mensal'),duplicar=montar(1,null);
const contexto={document:{querySelectorAll:()=>[novo.grupo,reparcelar.grupo,duplicar.grupo]},setTimeout:fn=>fn()};
vm.runInNewContext(fonte.slice(inicio,fim),contexto);
const assertEstado=({formulario,grupo,rotulo},texto,oculto,obrigatorio)=>{
 assert.equal(rotulo.textContent,texto);
 assert.equal(grupo.hidden,oculto);
 assert.equal(formulario.elements.vencimento.required,obrigatorio);
 assert.equal(formulario.elements.vencimento.value,'2026-12-20','A data informada não pode ser alterada pelo rótulo');
};
assertEstado(novo,'Vencimento',false,true);
assertEstado(reparcelar,'Primeiro vencimento',false,true);
assertEstado(duplicar,'Vencimento',false,true);
novo.formulario.elements.quantidade.value='3';
novo.formulario.elements.quantidade.emitir('input');
assertEstado(novo,'Primeiro vencimento',false,true);
for(const modo of ['semanal','quinzenal','intervalo']){
 novo.formulario.elements.modo.value=modo;
 novo.formulario.elements.modo.emitir('change');
 assertEstado(novo,'Primeiro vencimento',false,true);
}
novo.formulario.elements.modo.value='prazos';
novo.formulario.elements.modo.emitir('change');
assertEstado(novo,'Data-base',false,true);
novo.formulario.elements.quantidade.value='1';
novo.formulario.elements.quantidade.emitir('input');
assertEstado(novo,'Data-base',false,true);
novo.formulario.elements.modo.value='datas';
// Mesmo ajuste chamado pela geração de prévia ao trocar o modo programaticamente.
contexto.atualizarVencimentoFinanceiro(novo.formulario);
assertEstado(novo,'Vencimento',true,false);
assert.ok(fonte.includes("campo.required=modo.value==='datas';atualizarVencimentoFinanceiro(f);"),'Prévia deve atualizar o rótulo');
novo.formulario.elements.modo.value='mensal';
novo.formulario.emitir('reset');
assertEstado(novo,'Vencimento',false,true);
duplicar.formulario.elements.quantidade.value='4';
duplicar.formulario.elements.quantidade.emitir('change');
assertEstado(duplicar,'Primeiro vencimento',false,true);
assertEstado(reparcelar,'Primeiro vencimento',false,true);
console.log('Rótulos financeiros: inclusão, reparcelamento, duplicação, prazos e datas individuais OK.');
