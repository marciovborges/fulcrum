# Publicação de homologação

Somente os diretórios fulcrum-teste e proventus-teste podem ser substituídos. Não utilizar os diretórios de produção. Confirmar previamente no painel da hospedagem a raiz documental de cada subdomínio e suspender externamente os acessos HTTP e processos CLI.

1. Preparar os candidatos privados, dependências e recursos públicos com os scripts correspondentes.
2. Conferir a lista completa de recursos públicos e os pontos de entrada. Não publicar configurações, dependências ou arquivos internos.
3. Preservar os diretórios públicos anteriores em área privada, com permissões restritas. Registrar os caminhos e commits. Se o diretório de teste não existir, registrar essa condição.
4. Ativar os aplicativos privados em manutenção. Publicar somente os diretórios preparados, com diretórios legíveis pelo servidor web e arquivos públicos com modo 644. Não substituir links simbólicos nem raízes documentais não confirmadas.
5. Conferir os pontos de entrada com verificar_entradas_homologacao.sh. Executar diagnóstico, backup e migrações conforme MIGRACAO-HOMOLOGACAO.md, utilizando --manutencao-existente quando aplicável.
6. Antes de liberar o acesso, verificar que nenhum arquivo privado está exposto. Realizar a aceitação operacional conforme ACEITACAO-OPERACIONAL.md.

## Recuperação

Manter os acessos externos suspensos. Restaurar os diretórios públicos anteriores e executar a reversão dos aplicativos privados somente após confirmar a compatibilidade dos bancos. Se houve DDL parcial ou incompatível, revisar e restaurar os bancos isolados antes da liberação. Não apagar as evidências nem os arquivos de trava.

A troca dos diretórios públicos é uma operação administrativa manual nesta versão. Não há autorização para execução em produção. A homologação real depende da confirmação dos caminhos e permissões da hospedagem.
