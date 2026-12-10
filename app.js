// Usado pelas páginas protegidas: confere a sessão no PHP e carrega as tabelas do banco.

// Esconde a página até o PHP confirmar que há um usuário logado.
document.documentElement.style.visibility = 'hidden';

function irParaLogin() {
  window.location.href = 'login.html';
}

async function buscarJson(url) {
  const resp = await fetch(url);
  if (resp.status === 401) {
    irParaLogin();
    throw new Error('Sessão expirada.');
  }
  return resp.json();
}

// Preenche cada <tbody data-fonte="arquivo.php" data-colunas="a,b,c"> com o GET do PHP.
async function carregarTabelas() {
  const corpos = document.querySelectorAll('tbody[data-fonte]');
  for (const tbody of corpos) {
    const colunas = tbody.dataset.colunas.split(',');
    try {
      const resp = await buscarJson(tbody.dataset.fonte);
      tbody.textContent = '';
      resp.dados.forEach((linha) => {
        const tr = document.createElement('tr');
        colunas.forEach((col) => {
          const td = document.createElement('td');
          let valor = linha[col] ?? '';
          if (col === 'status' || col === 'tipo') {
            valor = String(valor).charAt(0).toUpperCase() + String(valor).slice(1);
          }
          td.textContent = valor;
          tr.appendChild(td);
        });
        if (tbody.dataset.acoes && typeof window.acoesLinha === 'function') {
          tr.appendChild(window.acoesLinha(linha));
        }
        tbody.appendChild(tr);
      });
    } catch (erro) {
      tbody.textContent = '';
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = colunas.length;
      td.textContent = 'Não foi possível carregar os dados.';
      tr.appendChild(td);
      tbody.appendChild(tr);
    }
  }
}

// Pergunta ao PHP quem está logado e mostra o nome no menu.
async function mostrarUsuario() {
  const resp = await buscarJson('sessao.php');
  const span = document.getElementById('usuario-logado');
  if (span) {
    span.textContent = 'Olá, ' + resp.usuario.nome;
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  try {
    await mostrarUsuario();
    document.documentElement.style.visibility = '';
    carregarTabelas();
  } catch (erro) {
    irParaLogin();
  }
});
