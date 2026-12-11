# Requisito obrigatório de ajuda contextual
Toda tela visual deve usar pagina() e possuir entrada específica em Ajuda::TEXTOS. Ao alterar uma tela, revisar a ajuda no mesmo commit, incluindo finalidade, campos, operações, permissões, restrições e exemplos quando úteis. Rotas com variantes devem detalhar cada variante conforme evolução. Executar php tests/ajuda.php; o teste detecta rotas GET literais sem ajuda, mas não garante atualidade sem revisão humana. Respostas de API e downloads não são telas. Ajuda em dialog modal nativo, sem perda de formulário. Revisar visual e conteúdo na homologação.

## Identidade visual das sobreposições
Novas janelas modais devem reutilizar janela-sobreposta, janela-sobreposta-cabecalho, janela-sobreposta-corpo e janela-sobreposta-rodape. Fundo #dce8f0, cabeçalho #2d506e, texto #182d40, backdrop escurecido. Usar showModal(), fechamento explícito e Escape, retorno de foco e botões type=button. Revisar contraste e responsividade na homologação.

## Legibilidade

Textos curtos podem usar um parágrafo. Textos extensos devem usar seções temáticas com subtítulos e parágrafos curtos, separando consulta, cadastro, operações, restrições e exemplos quando pertinentes. Preservar todas as regras de negócio e escapar o conteúdo HTML. A janela mantém rolagem interna e espaçamento entre seções.
