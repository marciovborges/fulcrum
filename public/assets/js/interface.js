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
