# Padrão de interface do Fulcrum

Norma permanente para telas existentes e futuras.

- Listagens tabulares compactas: uma linha por registro operacional (parcela no financeiro), cabeçalho #2D506E, alternância #FFFFFF / #E8EFF5, destaque #D3E1ED. Valores à direita, datas DD/MM/AAAA, rolagem horizontal quando necessária.
- Ações por ícones SVG com title e nome acessível, foco por teclado e confirmação de operações destrutivas. Não substituir controles sem preservar permissões, CSRF e regras de negócio.
- Formulários de operações em janelas sobrepostas quando apropriado, com padrão existente e ajuda contextual.
- Campos obrigatórios: atributo required quando aplicável, asterisco vermelho no rótulo, legenda por formulário, atualização dinâmica, validação no servidor independente do navegador. Campos opcionais sem asterisco. Preservar dados não sensíveis em erros e apresentar mensagem específica.
- Conferir obrigatoriedade condicional com as regras PHP; não tornar campos obrigatórios apenas por estética.
- Homologar telas em desktop e dispositivos móveis, teclado, permissões, erros e operações destrutivas.

## Implantação

A camada CSS/JS compartilhada estabelece zebramento e marcação de campos HTML required. A conversão das listagens em painéis para tabelas, substituição de ações por ícones, revisão de campos sem rótulo ou sem required, tratamento de erros do servidor e reorganização do menu exigem revisão individual. Não considerar esta etapa homologação integral.

## Estrutura de navegação

Em desktop, menu lateral e conteúdo ocupam a altura disponível da janela, com rolagens independentes. O menu só apresenta rolagem quando excede a altura disponível. Em telas estreitas, o menu expandido ocupa até 40% da altura, preservando a área de trabalho; recolhido, libera toda a altura. O controle externo permanece fixo. A impressão não deve recortar conteúdo por altura ou overflow.

## Ações financeiras individuais

Cada parcela apresenta ícones independentes para documentos, edição/reparcelamento, duplicação, edição da parcela, baixa, cancelamento e estorno quando autorizados. Operações com formulário abrem diálogo próprio; nenhum ícone executa uma escrita diretamente. Os rótulos acessíveis e títulos identificam a ação. Campos de parcelamento e anexos têm obrigatoriedade condicionada ao modo escolhido.

## Formulários administrativos

Identificadores numéricos positivos usam controles numéricos; estados binários usam seleção explícita, sem valor padrão. Os rótulos devem indicar a entidade correspondente. A validação no servidor permanece obrigatória.

O título HTML da aba do navegador é fixo: Fulcrum, inclusive durante manutenção. Os títulos internos das páginas continuam específicos da funcionalidade.

Favicon institucional em public/assets/favicon.svg: representação geométrica de alavanca e ponto de apoio, nas cores da interface. Referenciado no layout principal e na manutenção.

## Formatação brasileira e operações

- Datas visíveis DD/MM/AAAA; data e hora DD/MM/AAAA HH:mm:ss; competências MM/AAAA. Usar Formato do núcleo. Preservar ISO em SQL, filtros, atributos value de campos date e integrações técnicas.
- Valores monetários em reais com duas casas decimais, vírgula decimal e ponto de milhar; negativos -R$ 1.500,00. Em colunas com unidade R$ no cabeçalho, usar apenas o número formatado. Percentuais e quantidades seguem a convenção brasileira com precisão adequada ao domínio.
- Máscaras monetárias devem normalizar o valor enviado ao servidor sem alterar a precisão ou a validação financeira; não converter campos técnicos indiscriminadamente.
- Operações principais devem utilizar botões padronizados e formulários explícitos ou diálogos acessíveis. Não utilizar details/summary como acesso principal a operações. Expansores ficam restritos a informações complementares.
- Revisar individualmente tabelas, relatórios e formulários, preservando permissões, CSRF, navegação e acessibilidade. A norma não implica que todas as telas existentes já estejam migradas.

### Tipografia do menu lateral
Itens principais e Sair: 12 px; subitens, usuário e contexto empresarial: 11 px. Peso 400, inclusive seleção ativa. Marca preservada. Manter dimensões, ícones e navegação existentes.

### Indicadores operacionais
Cartões responsivos com altura automática, preenchimento de 12 px, título de seção 16 px, título de cartão 14 px sem sublinhado permanente, descrições 12 px à esquerda e valores 14 px peso 500 à direita. Preservar links, foco acessível, cálculos e permissões. Notas explicativas de 11 px. Usar classes indicadores-operacionais e indicador-operacional.
