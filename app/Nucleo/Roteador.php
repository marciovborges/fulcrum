<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use Closure;
final class Roteador {
    private array $rotas=[];
    public function adicionar(string $metodo,string $caminho,Closure $acao): void {
        $this->rotas[strtoupper($metodo)][$caminho]=$acao;
    }
    public function executar(string $metodo,string $uri): void {
        $caminho=parse_url($uri,PHP_URL_PATH) ?: '/';
        $acao=$this->rotas[strtoupper($metodo)][$caminho] ?? null;
        if ($acao === null) {http_response_code(404); echo 'Página não encontrada.'; return;}
        $acao();
    }
}
