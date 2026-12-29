<?php
// Recebe o formulário de simulação e envia por e-mail para a Angela.
const PARA = 'angelarmconsultoria@gmail.com';
const DE   = 'comercial@infococorretora.com.br';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

function sair(int $codigo, bool $ok): void {
  http_response_code($codigo);
  echo json_encode(['ok' => $ok]);
  exit;
}
function campo(string $nome): string {
  $v = $_POST[$nome] ?? '';
  if (!is_string($v)) return '';
  $v = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v));
  return preg_match('//u', $v) ? $v : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sair(405, false);

// Só aceita envios feitos pelo próprio site
$origem = preg_replace('/^www\./', '', (string) parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST));
if ($origem !== 'infococorretora.com.br') sair(403, false);

// Campo invisível: só robô preenche
if (campo('site') !== '') sair(200, true);

$nome = campo('nome');
$tel  = preg_replace('/\D/', '', campo('whatsapp'));
$interesse = campo('interesse');
$credito   = campo('credito');
$parcela   = campo('parcela');

$interesses = ['Imóvel', 'Veículo', 'Seguro'];
$creditos = ['Até R$ 100 mil', 'De R$ 100 mil a R$ 200 mil', 'De R$ 200 mil a R$ 300 mil', 'De R$ 300 mil a R$ 500 mil', 'Acima de R$ 500 mil'];
$parcelas = ['Até R$ 500', 'De R$ 500 a R$ 1.000', 'De R$ 1.000 a R$ 2.000', 'De R$ 2.000 a R$ 3.000', 'Acima de R$ 3.000'];

if ($nome === '' || strlen($nome) > 200
  || !preg_match('/^[1-9]{2}\d{8,9}$/', $tel)
  || !in_array($interesse, $interesses, true)
  || !in_array($credito, $creditos, true)
  || !in_array($parcela, $parcelas, true)
  || campo('aceite') === '') sair(400, false);

$data = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y H:i');
$corpo = implode("\r\n", [
  'Novo pedido de simulação pelo site', '',
  "Nome: $nome",
  'WhatsApp: ' . campo('whatsapp'),
  "Interesse: $interesse",
  "Crédito: $credito",
  "Parcela: $parcela", '',
  "Chamar no WhatsApp: https://wa.me/55$tel", '',
  "Enviado em $data",
]);
$assunto = '=?UTF-8?B?' . base64_encode("Novo pedido de simulação: $interesse") . '?=';
$cabecalhos = implode("\r\n", [
  'From: In Foco Site <' . DE . '>',
  'MIME-Version: 1.0',
  'Content-Type: text/plain; charset=UTF-8',
  'Content-Transfer-Encoding: base64',
]);
$ok = mail(PARA, $assunto, chunk_split(base64_encode($corpo)), $cabecalhos, '-f' . DE);
sair($ok ? 200 : 500, $ok);
