<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
final class Correio {
 public static function enviar(string $destino,string $assunto,string $texto):void {
  if(!class_exists(PHPMailer::class))throw new RuntimeException('Transporte de e-mail indisponível.');
  $host=Ambiente::obter('SMTP_HOST');$usuario=Ambiente::obter('SMTP_USUARIO');$senha=Ambiente::obter('SMTP_SENHA');$remetente=Ambiente::obter('SMTP_REMETENTE');$seg=Ambiente::obter('SMTP_SEGURANCA','tls');
  if(!$host||!$usuario||!$senha||!filter_var($remetente,FILTER_VALIDATE_EMAIL)||!filter_var($destino,FILTER_VALIDATE_EMAIL)||!in_array($seg,['tls','ssl'],true))throw new RuntimeException('Configuração de e-mail inválida.');
  $m=new PHPMailer(true);$m->isSMTP();$m->Host=$host;$m->Port=(int)Ambiente::obter('SMTP_PORTA','587');$m->SMTPAuth=true;$m->Username=$usuario;$m->Password=$senha;$m->SMTPSecure=$seg==='tls'?PHPMailer::ENCRYPTION_STARTTLS:PHPMailer::ENCRYPTION_SMTPS;$m->Timeout=10;$m->CharSet='UTF-8';$m->SMTPDebug=0;
  $m->setFrom($remetente,Ambiente::obter('SMTP_NOME','Fulcrum'));$m->addAddress($destino);$m->Subject=$assunto;$m->Body=$texto;$m->isHTML(false);
  try{$m->send();}catch(\Throwable $e){throw new RuntimeException('Falha no envio de e-mail.');}
 }
}
