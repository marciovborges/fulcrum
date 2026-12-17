<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/Nucleo/Formato.php';
use Fulcrum\Nucleo\Formato;
$casos = [
    [Formato::data('2027-02-10'), '10/02/2027'],
    [Formato::data('2027-02-10 14:30:00'), '10/02/2027 14:30:00'],
    [Formato::data('2028-02-29'), '29/02/2028'],
    [Formato::data('2027-02-29'), '2027-02-29'],
    [Formato::data(null), '—'],
    [Formato::competencia('2027-02-01'), '02/2027'],
    [Formato::competencia('2027-02'), '02/2027'],
    [Formato::moeda('7200.00'), 'R$ 7.200,00'],
    [Formato::moeda('-1500.00'), '-R$ 1.500,00'],
    [Formato::moeda('0.00'), 'R$ 0,00'],
    [Formato::moeda(null), '—'],
    [Formato::numero('1500.250', 3), '1.500,250'],
    [Formato::moeda('9999999999999999.99'), 'R$ 9.999.999.999.999.999,99'],
    [Formato::moeda('9999999999999999.90'), 'R$ 9.999.999.999.999.999,90'],
    [Formato::numero('999.995'), '1.000,00'],
    [Formato::numero('-0.004'), '0,00'],
    [Formato::numero('1234.56785', 4), '1.234,5679'],
    [Formato::numero('999.5', 0), '1.000'],
];
foreach ($casos as [$atual,$esperado]) {
    if ($atual !== $esperado) throw new RuntimeException("Formato inesperado: $atual; esperado: $esperado");
}
echo "Formatação brasileira: testes aprovados.\n";
