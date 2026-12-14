[English](/README.md) | **Português Brasileiro** | [Español](/docs/README-es.md)

# Devolução de submissões para correção

Plugin para Open Journal Systems (OJS) que permite devolver uma submissão à pessoa que a enviou para corrigir arquivos ou metadados antes da avaliação.

## Compatibilidade

Use o ramo `stable-3_3_0` com OJS 3.3. Para OJS 3.5, use o ramo `main`.

## Instalação

1. No painel do periódico, acesse **Configurações > Website > Plugins > Enviar novo plugin**.
2. Selecione o pacote `returnSubmission.tar.gz` compatível com a versão do OJS e clique em **Salvar**.
3. Em **Plugins instalados**, habilite **Devolução de submissões para correção** em cada periódico em que deseja disponibilizar a ação.

Para instalar a partir do código-fonte, coloque o plugin em `plugins/generic/returnSubmission` e registre sua instalação com o comando abaixo, executado na raiz do OJS. Em seguida, habilite o plugin no periódico.

```sh
php lib/pkp/tools/installPluginVersion.php plugins/generic/returnSubmission/version.xml
```

## Instruções de uso

1. No fluxo editorial, abra uma submissão que ainda esteja na etapa **Submissão**.
2. No grupo de ações editoriais, selecione **Devolver para correção**, revise a mensagem e mantenha o link para a primeira etapa do formulário. Para devolver sem notificar os autores, selecione **Não enviar email ao autor**.
3. Confirme a devolução. Se o envio estiver selecionado, o OJS enviará a mensagem aos autores da publicação. A pessoa que fez a submissão retoma o formulário na etapa **Início**, revisa os arquivos e os metadados e confirma o reenvio.

Editores do periódico e editores de seção responsáveis pela submissão podem usar a ação conforme suas permissões editoriais. A devolução fica disponível antes da primeira decisão editorial ou rodada de avaliação.

O OJS mantém o mesmo registro, arquivos e metadados. O histórico editorial guarda a data do envio anterior e registra os e-mails enviados. Enquanto estiver como rascunho, a submissão sai do total de recebidas. Quando a pessoa conclui o formulário novamente, ela volta a contar no período do novo envio. Aplicam-se as permissões nativas de exclusão de rascunhos.

## Testes

Execute os comandos a partir da raiz do OJS, com o plugin instalado em `plugins/generic/returnSubmission`.

### Testes unitários

```sh
lib/pkp/lib/vendor/bin/phpunit -c lib/pkp/tests/phpunit-env2.xml \
  plugins/generic/returnSubmission/tests
```

### Testes de integração

Use uma instalação de teste com o conjunto de dados `publicknowledge` da PKP e configure o OJS para enviar e-mails ao Mailpit. Informe ao Cypress o endereço HTTP do Mailpit.

```sh
CYPRESS_MAILPIT_URL=http://127.0.0.1:8025 npx cypress run \
  --config integrationFolder=plugins/generic/returnSubmission/cypress/tests
```

## Créditos

Este plugin foi patrocinado por Scientific Electronic Library Online (SciELO) e pela revista REGEPE, da Associação Nacional de Estudos em Empreendedorismo e Gestão de Pequenas Empresas (ANEGEPE).

Desenvolvido por Lepidus Tecnologia.
