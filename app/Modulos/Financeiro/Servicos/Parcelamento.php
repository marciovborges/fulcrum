<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use DateTimeImmutable;
use DomainException;
final class Parcelamento {
    public static function data(string $v):DateTimeImmutable {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if(!$d||$d->format('Y-m-d')!==$v||$v<'1000-01-01')throw new DomainException('Data inválida.');
        return $d;
    }
    public static function gerar(string $valor,string $base,int $quantidade,string $modo='mensal',int $intervalo=30,array $prazos=[]):array {
        $d=self::data($base);
        if(!in_array($modo,['mensal','semanal','quinzenal','intervalo','prazos'],true))throw new DomainException('Periodicidade inválida.');
        if($modo==='prazos'){
            $quantidade=count($prazos);$anterior=-1;
            foreach($prazos as $p){if(!is_int($p)||$p<0||$p>36500||$p<=$anterior)throw new DomainException('Prazo inválido.');$anterior=$p;}
        }
        if($quantidade<1||$quantidade>360||($modo==='intervalo'&&($intervalo<1||$intervalo>365)))throw new DomainException('Parcelamento inválido.');
        $total=Titulos::centavos($valor);
        if($total<$quantidade)throw new DomainException('Valor insuficiente para as parcelas.');
        $linhas=[];
        for($i=0;$i<$quantidade;$i++){
            if($modo==='mensal'){
                $m=$d->modify('first day of this month')->modify('+'.$i.' months');
                $v=$m->setDate((int)$m->format('Y'),(int)$m->format('m'),min((int)$d->format('d'),(int)$m->format('t')));
            }else{
                $dias=$modo==='prazos'?$prazos[$i]:$i*match($modo){'semanal'=>7,'quinzenal'=>15,default=>$intervalo};
                $v=$d->modify('+'.$dias.' days');
            }
            $data=$v->format('Y-m-d');self::data($data);
            $linhas[]=['vencimento'=>$data,'valor'=>Titulos::decimal(intdiv($total,$quantidade)+($i<$total%$quantidade?1:0))];
        }
        return $linhas;
    }
}
