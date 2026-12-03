# Cadastro compartilhado de serviços

Complementa EVOLUCAO-CONTRATOS-SERVICOS.md com referência funcional às seis telas de serviços apresentadas em 30/11/2026. Não reproduzir dados reais.

## Dados e listagem
Reutilizar estoque_servicos e grupos existentes. Código interno textual único por empresa, geração automática concorrente segura, preservação de códigos importados e zeros à esquerda. Nome, descrição, grupo, unidade de cobrança (hora, visita, mensalidade, unidade), custo, preço e comissão. Aceitar preço padrão zero para negociação contratual; distinguir de gratuidade efetiva e exigir preço autorizado na operação quando aplicável. Busca por código/nome, filtros por grupo e situação, paginação, visualização, edição e inativação sem excluir histórico.

## Detalhes e comercial
Campos extras nome/valor por serviço, isolados por empresa. Avaliar disponibilidade independente em contratos, vendas, PDV, orçamentos e ordens de serviço; não habilitar módulos ainda inexistentes. Preservar preços e descrições históricos nos documentos. Permissões específicas para editar catálogo e negociar preços, sem conceder acesso financeiro ou estoque indevidamente.

## Fotos
Etapa posterior: até 10 imagens, 5 MB por arquivo, JPEG/PNG/GIF conforme validação real de conteúdo; armazenamento privado, autorização de leitura, limites, ordenação e foto principal. Não aceitar arquivos executáveis.

## Fiscal
Preparar classificação opcional: atividade, item LC 116, código municipal, NBS, CNAE e descrição fiscal; parâmetros de ISS, PIS, COFINS, CSLL, IR, INSS, retenção ISS, deduções e construção civil. Campos não informados não equivalem a alíquota zero. Configuração por empresa e vigência, extensível para mudanças tributárias incluindo IBS/CBS. Não calcular tributos nem emitir NFS-e sem requisitos atuais, município, regime e homologação contábil/fiscal. Não presumir que opções do sistema de referência são regras legais universais.

## Fornecedores
Vínculo opcional com pessoas fornecedoras ativas da mesma empresa, sem implementar módulo de compras nesta fase.

## Prioridades
P1: código, unidade, busca, interface, permissões e integração contratual com preço negociado. P2: campos extras, disponibilidade por canal e fornecedores. P3: fotos e preparação fiscal, sem emissão automática. Migrações aditivas, compatibilidade legada, testes de isolamento, concorrência, autorização, preços e importação; CI e homologação antes de ativação.
