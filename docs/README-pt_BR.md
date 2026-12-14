[English](/README.md) | **Português Brasileiro** | [Español](/docs/README-es.md)

# Devolução de submissões para correção

Plugin para Open Journal Systems (OJS) que permite devolver uma submissão à pessoa que a enviou para corrigir arquivos ou metadados antes da avaliação.

## Compatibilidade

Use o ramo `main` com OJS 3.5. Para OJS 3.3, use o ramo `stable-3_3_0`.

## Instalação

1. No painel do periódico, acesse **Configurações > Website > Plugins > Enviar novo plugin**.
2. Selecione o pacote `returnSubmission.tar.gz` compatível com a versão do OJS e clique em **Salvar**.
3. Em **Plugins instalados**, habilite **Devolução de submissões para correção** em cada periódico em que deseja disponibilizar a ação.

Para instalar a partir do código-fonte, coloque o plugin em `plugins/generic/returnSubmission` e registre sua instalação com o comando abaixo, executado na raiz do OJS. Em seguida, habilite o plugin no periódico.

```sh
php lib/pkp/tools/installPluginVersion.php plugins/generic/returnSubmission/version.xml
```

## Instruções de uso

1. Na etapa **Submissão**, selecione **Devolver para correção**.

   ![Botão Devolver para correção nas ações editoriais](images/return-pt_BR-action.png)

2. Descreva os ajustes necessários no e-mail aos autores ou selecione **Ignorar este e-mail** para devolver a submissão sem enviar a mensagem.

   ![Tela de confirmação com o e-mail aos autores](images/return-pt_BR-mail.png)

3. Confirme a devolução. Quem fez a submissão poderá corrigi-la e enviá-la novamente.

## Testes

Execute os comandos a partir da raiz do OJS, com o plugin instalado em `plugins/generic/returnSubmission`.

### Testes unitários

```sh
lib/pkp/lib/vendor/bin/phpunit -c lib/pkp/tests/phpunit.xml --no-coverage \
  plugins/generic/returnSubmission/tests
```

### Testes de integração

Use uma instalação de teste com o conjunto de dados `publicknowledge` da PKP e configure o OJS para enviar e-mails ao Mailpit. Informe ao Cypress o endereço HTTP do Mailpit.

```sh
CYPRESS_MAILPIT_URL=http://127.0.0.1:8025 npx cypress run \
  --config specPattern=plugins/generic/returnSubmission/cypress/tests/ReturnSubmission.cy.js
```

## Créditos

Este plugin foi patrocinado por Scientific Electronic Library Online (SciELO) e pela revista REGEPE, da Associação Nacional de Estudos em Empreendedorismo e Gestão de Pequenas Empresas (ANEGEPE).

Desenvolvido por Lepidus Tecnologia.
