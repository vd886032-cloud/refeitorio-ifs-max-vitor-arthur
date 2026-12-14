// =====================================================================
// Refeitório IFS — lógica do front-end
// Conversa com a API PHP usando fetch() e JSON.
// =====================================================================
const API = 'https://refeitorio-ifs-max-vitor-arthur.ethiodeploy.app/api';
const TIPOS = { ALMOCO: 'Almoço', JANTAR: 'Jantar' };
const CATEGORIAS = {
  PRATO_PRINCIPAL: 'Prato', ACOMPANHAMENTO: 'Acomp.', SALADA: 'Salada',
  SOBREMESA: 'Sobremesa', BEBIDA: 'Bebida'
};

// localStorage é um banco NÃO relacional do tipo CHAVE-VALOR dentro do navegador
let matricula = localStorage.getItem('matricula') || '';

// ---------- utilidades ----------
const $ = (sel) => document.querySelector(sel);

function escapar(texto) {            // evita XSS ao inserir texto no HTML
  const div = document.createElement('div');
  div.textContent = texto ?? '';
  return div.innerHTML;
}

function formatarData(iso) {
  const [a, m, d] = iso.split('-');
  const dia = new Date(+a, m - 1, +d);
  return dia.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' });
}

function avisar(msg, erro = false) {
  const el = $('#aviso');
  el.textContent = msg;
  el.className = 'aviso mostrar' + (erro ? ' erro' : '');
  clearTimeout(avisar.t);
  avisar.t = setTimeout(() => (el.className = 'aviso'), 3200);
}

// MODO DEMONSTRAÇÃO: o GitHub Pages não roda PHP nem MySQL.
// Lá, o app lê os arquivos JSON da pasta demo/ (gerados a partir da sua API)
// e não permite reservar. Para testar localmente: http://localhost/refeitorio/?demo
const DEMO = new URLSearchParams(location.search).has('demo');

async function api(caminho, opcoes = {}) {
  if (DEMO) return apiDemo(caminho, opcoes);
  const resp = await fetch(`${API}/${caminho}`, {
    headers: { 'Content-Type': 'application/json' }, ...opcoes
  });
  const dados = await resp.json();
  if (!resp.ok) throw new Error(dados.erro || 'Erro inesperado');
  return dados;
}

async function apiDemo(caminho, opcoes) {
  if (opcoes.method === 'POST') {
    throw new Error('Demonstração online: as reservas só funcionam no servidor com PHP + MySQL.');
  }
  const arquivo = caminho.startsWith('reservas') ? 'reservas.json' : caminho.split('?')[0].replace('.php', '.json');
  const resp = await fetch(`demo/${arquivo}`);
  if (!resp.ok) throw new Error('Arquivo de demonstração não encontrado: demo/' + arquivo);
  return resp.json();
}

// ---------- CARDÁPIO ----------
async function carregarCardapios() {
  const area = $('#lista-cardapios');
  let cardapios;
  try {
    cardapios = await api('cardapios.php');
    localStorage.setItem('cache_cardapios', JSON.stringify(cardapios)); // cópia offline
  } catch {
    cardapios = JSON.parse(localStorage.getItem('cache_cardapios') || '[]');
    if (cardapios.length) avisar('Sem conexão: mostrando o último cardápio salvo.', true);
  }
  if (!cardapios.length) {
    area.innerHTML = '<p class="dica">Nenhum cardápio publicado.</p>';
    return;
  }
  area.innerHTML = cardapios.map(cardHtml).join('');
}

function cardHtml(c) {
  const pct = Math.round((c.vagas_disponiveis / c.vagas_total) * 100);
  const itens = c.alimentos.map(a => `
      <li><strong>${CATEGORIAS[a.categoria]}:</strong> ${escapar(a.nome)}
        ${a.gluten ? '<span class="selo">glúten</span>' : ''}
        ${a.lactose ? '<span class="selo">lactose</span>' : ''}</li>`).join('');
  const esgotado = c.vagas_disponiveis === 0;
  return `
    <article class="cartao refeicao">
      <header>
        <h3>${TIPOS[c.tipo]}</h3>
        <span class="data">${formatarData(c.data_refeicao)}</span>
      </header>
      <ul>${itens}</ul>
      ${c.observacao ? `<p class="obs">ℹ️ ${escapar(c.observacao)}</p>` : ''}
      <div class="barra ${pct < 20 ? 'baixa' : ''}"><span style="width:${pct}%"></span></div>
      <span class="vagas">${c.vagas_disponiveis} de ${c.vagas_total} vagas</span>
      <button data-reservar="${c.id_cardapio}" ${esgotado ? 'disabled' : ''}>
        ${esgotado ? 'Esgotado' : 'Reservar'}
      </button>
    </article>`;
}

// ---------- RESERVAS ----------
async function enviarAcao(acao, idCardapio) {
  if (!matricula) {
    avisar('Informe sua matrícula primeiro.', true);
    $('#matricula').focus();
    return;
  }
  try {
    const r = await api('reservas.php', {
      method: 'POST',
      body: JSON.stringify({ acao, matricula, id_cardapio: Number(idCardapio) })
    });
    avisar(r.mensagem);
    await Promise.all([carregarCardapios(), carregarReservas(), carregarPainel()]);
  } catch (e) {
    avisar(e.message, true);
  }
}

async function carregarReservas() {
  const area = $('#lista-reservas');
  if (!matricula) return;
  try {
    const reservas = await api(`reservas.php?matricula=${encodeURIComponent(matricula)}`);
    if (!reservas.length) {
      area.innerHTML = '<p class="dica">Você ainda não tem reservas.</p>';
      return;
    }
    area.innerHTML = reservas.map(r => `
      <div class="cartao reserva">
        <div>
          <strong>${TIPOS[r.tipo]}</strong> · ${formatarData(r.data_refeicao)}<br>
          <span class="etiqueta ${r.status}">${r.status}</span>
        </div>
        ${r.status === 'RESERVADA'
          ? `<button class="secundario" data-cancelar="${r.id_cardapio}">Cancelar</button>` : ''}
      </div>`).join('');
  } catch (e) {
    area.innerHTML = `<p class="dica">${escapar(e.message)}</p>`;
  }
}

// ---------- PAINEL DA GESTÃO ----------
async function carregarPainel() {
  try {
    const linhas = await api('painel.php');
    $('#corpo-painel').innerHTML = linhas.map(l => `
      <tr>
        <td>${formatarData(l.data_refeicao)}</td>
        <td>${TIPOS[l.tipo]}</td>
        <td>${l.vagas_disponiveis}/${l.vagas_total}</td>
        <td>${l.reservadas}</td><td>${l.consumidas}</td><td>${l.canceladas}</td>
      </tr>`).join('');
  } catch { /* offline: mantém a tabela como estava */ }
}

// ---------- IDENTIFICAÇÃO ----------
async function identificar(m) {
  try {
    const aluno = await api(`aluno.php?matricula=${encodeURIComponent(m)}`);
    matricula = m;
    localStorage.setItem('matricula', m);
    $('#saudacao').textContent =
      `Olá, ${aluno.nome.split(' ')[0]}! ${aluno.curso} · ${aluno.cartao ?? 'sem cartão'}`;
    carregarReservas();
  } catch (e) {
    avisar(e.message, true);
  }
}

// ---------- EVENTOS ----------
$('#form-matricula').addEventListener('submit', (ev) => {
  ev.preventDefault();
  identificar($('#matricula').value.trim());
});

document.addEventListener('click', (ev) => {
  const alvo = ev.target;
  if (alvo.dataset.reservar) enviarAcao('reservar', alvo.dataset.reservar);
  if (alvo.dataset.cancelar && confirm('Cancelar esta reserva?')) enviarAcao('cancelar', alvo.dataset.cancelar);
  if (alvo.classList.contains('aba')) {
    document.querySelectorAll('.aba, .tela').forEach(el => el.classList.remove('ativa'));
    alvo.classList.add('ativa');
    $('#' + alvo.dataset.tela).classList.add('ativa');
  }
});

function atualizarRede() {
  const el = $('#status-rede');
  el.textContent = navigator.onLine ? 'online' : 'offline';
  el.className = 'status ' + (navigator.onLine ? 'online' : 'offline');
}
window.addEventListener('online', () => { atualizarRede(); carregarCardapios(); });
window.addEventListener('offline', atualizarRede);

// ---------- PWA: service worker + botão instalar ----------
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('sw.js')
      .then(reg => console.log('Service Worker registrado:', reg.scope))
      .catch(err => console.error('Falha no Service Worker:', err));
  });
}

let eventoInstalar;
window.addEventListener('beforeinstallprompt', (ev) => {
  ev.preventDefault();
  eventoInstalar = ev;
  $('#btn-instalar').hidden = false;
});
$('#btn-instalar').addEventListener('click', async () => {
  $('#btn-instalar').hidden = true;
  eventoInstalar?.prompt();
  eventoInstalar = null;
});

// ---------- início ----------
if (DEMO) {
  document.querySelector('.topo .marca p').textContent = 'Campus Tobias Barreto · demonstração';
}
atualizarRede();
carregarCardapios();
carregarPainel();
if (matricula) { $('#matricula').value = matricula; identificar(matricula); }
