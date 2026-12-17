# Administração SaaS
Planos e assinaturas no banco central. Limites e mensalidades são configuráveis; nenhum preço comercial predefinido. A migração não altera organizações existentes. Nesta etapa não há cobrança automática nem bloqueio por assinatura. Antes de ativar limites, cadastrar planos e vincular organizações, validar concorrência e acesso. Provisionamento Hostinger permanece manual até verificar permissões de criação de bancos.

## Transição para Proventus

A opção `PROVENTUS_HABILITADO=true` no ambiente Fulcrum oculta integralmente o grupo Plataforma SaaS, sem link para o Proventus no menu, redireciona as consultas antigas de administradores e bloqueia gravações na rota SaaS antiga. O padrão é `false`, preservando o funcionamento atual. Ativar somente após homologação na Hostinger. Para reversão, voltar a `false`; os dados centrais permanecem compartilhados. Cadastros operacionais e administração de usuários não são removidos nesta etapa.

## Aceite da implantação em produção — 30/11/2026

Versão funcional homologada: `941432f23bcdb8bd32ad7bbac6732c7d37ef508a`. As duas execuções CI 46364360317 e 46364354971 foram aprovadas. O responsável informou aprovação das quatro verificações finais: ocultação integral do menu SaaS, acesso direto e autenticação independente no Proventus, funcionamento do financeiro e dos cadastros. A versão anterior 721fc04 teve nove verificações funcionais de produção aprovadas, sete migrações aplicadas e 19 testes automatizados aprovados. O aceite final é baseado no relato do responsável, sem inspeção SSH independente da última publicação. Não foram realizados testes de escrita administrativa com dados reais nesta validação final. A reversão por configuração permanece disponível. Este registro é exclusivamente documental e não exige republicação.
