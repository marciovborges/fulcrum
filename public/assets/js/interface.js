'use strict';
const botao = document.getElementById('alternar-menu');
if (botao) botao.addEventListener('click', () => {
    const recolhido = document.body.classList.toggle('menu-recolhido');
    botao.setAttribute('aria-expanded', String(!recolhido));
});
