// Botões de editar/excluir da tela de usuários (o restante do CRUD usa app.js e enviar.js).

const campoId = document.getElementById('usuario-id');
const campoNome = document.getElementById('usuario-nome');
const campoLogin = document.getElementById('usuario-login');
const botaoSalvar = document.getElementById('botao-salvar');
const botaoCancelar = document.getElementById('botao-cancelar');
const dicaSenha = document.getElementById('dica-senha');

function modoCadastro() {
  campoId.value = '';
  botaoSalvar.textContent = 'Cadastrar';
  botaoCancelar.hidden = true;
  dicaSenha.hidden = true;
}

function modoEdicao(usuario) {
  campoId.value = usuario.id;
  campoNome.value = usuario.nome;
  campoLogin.value = usuario.login;
  botaoSalvar.textContent = 'Salvar alterações';
  botaoCancelar.hidden = false;
  dicaSenha.hidden = false;
  campoNome.focus();
}

async function excluir(usuario) {
  if (!confirm('Excluir o usuário ' + usuario.nome + '?')) {
    return;
  }
  const dados = new FormData();
  dados.append('acao', 'excluir');
  dados.append('id', usuario.id);
  const resp = await fetch('usuario.php', { method: 'POST', body: dados });
  if (resp.status === 401) {
    window.location.href = 'login.html';
    return;
  }
  const json = await resp.json();
  const resultado = document.getElementById('resultado');
  resultado.textContent = json.mensagem + (json.erros.length ? ' ' + json.erros.join(' ') : '');
  carregarTabelas();
}

// Chamado pelo app.js para montar a coluna "Ações" de cada linha.
window.acoesLinha = function (usuario) {
  const td = document.createElement('td');
  const editar = document.createElement('button');
  editar.type = 'button';
  editar.textContent = 'Editar';
  editar.addEventListener('click', () => modoEdicao(usuario));
  const remover = document.createElement('button');
  remover.type = 'button';
  remover.textContent = 'Excluir';
  remover.addEventListener('click', () => excluir(usuario));
  td.append(editar, ' ', remover);
  return td;
};

// Chamado pelo enviar.js depois de salvar com sucesso.
window.aposSalvar = function () {
  modoCadastro();
  mostrarUsuario(); // o nome no menu muda se o usuário editou a si mesmo
};

botaoCancelar.addEventListener('click', () => {
  document.querySelector('form').reset();
  modoCadastro();
});
