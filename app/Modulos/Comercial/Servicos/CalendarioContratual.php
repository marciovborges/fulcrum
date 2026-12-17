<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use DateTimeImmutable;
use DomainException;
final class CalendarioContratual {
    public static function data(string $v):DateTimeImmutable {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if(!$d||$d->format('Y-m-d')!==$v||$v<'1000-01-01')throw new DomainException('Data inválida.');
        return $d;
    }
    public static function calcular(array $c,string $competencia,int $centavos,array $feriados):?array {
        $mes=self::data($competencia);
        if($mes->format('d')!=='01'||$centavos<=0||$centavos>999999999999999)throw new DomainException('Competência ou valor inválido.');
        $inicio=self::data($c['inicio']);$fim=empty($c['termino'])?null:self::data($c['termino']);
        $ultimo=$mes->modify('last day of this month');
        if($competencia<$c['primeira_competencia']||$inicio>$ultimo||($fim&&$fim<$mes)||$c['situacao']!=='ATIVO')return null;
        $dias=(int)$mes->format('t');
        $de=max($mes,$inicio);$ate=$fim?min($ultimo,$fim):$ultimo;
        $ativos=(int)$de->diff($ate)->days+1;
        $valor=!empty($c['proporcional'])?intdiv($centavos*$ativos+intdiv($dias,2),$dias):$centavos;
        if($valor===0)return null;
        if(!in_array($c['mes_cobranca'],['PROPRIO','SEGUINTE'],true))throw new DomainException('Mês de cobrança inválido.');
        $base=$c['mes_cobranca']==='SEGUINTE'?$mes->modify('+1 month'):$mes;
        $dia=function(int $n)use($base):DateTimeImmutable {
            if($n<1||$n>31)throw new DomainException('Dia inválido.');
            return $base->setDate((int)$base->format('Y'),(int)$base->format('m'),min($n,(int)$base->format('t')));
        };
        $geracao=$dia((int)$c['dia_geracao']);$vencimento=$dia((int)$c['dia_vencimento']);
        for($i=0;(int)$vencimento->format('N')>=6||in_array($vencimento->format('Y-m-d'),$feriados,true);$i++){
            if($i>=366)throw new DomainException('Calendário sem dia útil.');
            $vencimento=$vencimento->modify('+1 day');
        }
        if($geracao>$vencimento)throw new DomainException('Geração posterior ao vencimento.');
        return ['competencia'=>$competencia,'geracao'=>$geracao->format('Y-m-d'),'vencimento'=>$vencimento->format('Y-m-d'),'centavos'=>$valor];
    }
}
