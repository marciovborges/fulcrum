<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;

final class PeriodoConsulta {
    public static function resolver(string $periodo='atual', ?string $inicio=null, ?string $fim=null, ?\DateTimeImmutable $hoje=null): array {
        $hoje ??= new \DateTimeImmutable('today');
        $mes=$hoje->modify('first day of this month');
        $semana=$hoje->modify('monday this week');
        $datas=match($periodo){
            'hoje'=>[$hoje,$hoje],
            'semana'=>[$semana,$semana->modify('+6 days')],
            'anterior'=>[$mes->modify('-1 month'),$mes->modify('-1 day')],
            'atual'=>[$mes,$mes->modify('last day of this month')],
            'proximo'=>[$mes->modify('+1 month'),$mes->modify('+1 month')->modify('last day of this month')],
            'todos'=>[null,null],
            'mes'=>[self::validar($inicio)->modify('first day of this month'),self::validar($inicio)->modify('last day of this month')],
            'personalizado'=>[self::validar($inicio),self::validar($fim)],
            default=>throw new \DomainException('Período inválido.')
        };
        if($datas[0]!==null && $datas[0]>$datas[1])throw new \DomainException('Data inicial posterior à final.');
        return [$datas[0]?->format('Y-m-d'),$datas[1]?->format('Y-m-d')];
    }
    private static function validar(?string $data): \DateTimeImmutable {
        if($data===null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$data,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]))throw new \DomainException('Data do período inválida.');
        return new \DateTimeImmutable($data);
    }
}
