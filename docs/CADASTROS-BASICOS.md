# Base dos cadastros financeiros (proposta inicial)

A migração organizacional 003 cria pessoas (clientes e fornecedores), categorias financeiras e centros de custo, sempre vinculados a uma empresa. Contas financeiras já existem na migração 001. Pessoas podem acumular papéis de cliente e fornecedor. Documentos devem ser normalizados pela futura camada de serviço. Não importar 003 na hospedagem até a homologação do pacote 0.3.0. Não há interface nem permissões específicas implementadas para estes cadastros. A seleção múltipla é apenas contexto de consulta; gravações devem exigir empresa única autorizada.


## Atualização — classificação de pessoas

No cadastro de Pessoas, a classificação é independente do tipo (pessoa física ou jurídica).
Cliente, Fornecedor, Funcionário e Sócio são papéis cumulativos. Funcionário exige pessoa física;
Sócio pode ser pessoa física ou jurídica. A migração organizacional `041_pessoas_socios.sql`
acrescenta `socio` com valor padrão 0, sem reclassificar pessoas existentes.
