<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
final class DocumentosPessoa {
    public static function normalizar(string $valor):string {
        return strtoupper(preg_replace('/[.\-\/\s]/','',$valor));
    }
    public static function valido(string $doc,string $tipo):bool {
        if($tipo==='FISICA'){
            if(!preg_match('/^[0-9]{11}$/D',$doc)||count(array_unique(str_split($doc)))===1)return false;
            for($n=9;$n<=10;$n++){
                $s=0;for($i=0;$i<$n;$i++)$s+=(int)$doc[$i]*($n+1-$i);
                $d=($s*10)%11;if($d===10)$d=0;
                if($d!==(int)$doc[$n])return false;
            }
            return true;
        }
        if($tipo!=='JURIDICA'||!preg_match('/^[A-Z0-9]{12}[0-9]{2}$/D',$doc)||count(array_unique(str_split($doc)))===1)return false;
        foreach([12,13] as $n){
            $s=0;$peso=2;
            for($i=$n-1;$i>=0;$i--){
                $s+=(ord($doc[$i])-48)*$peso;
                $peso=$peso===9?2:$peso+1;
            }
            $resto=$s%11;$d=$resto<2?0:11-$resto;
            if($d!==(int)$doc[$n])return false;
        }
        return true;
    }
}
