# EletronTech

Electrical calculators and a floor-plan editor for low-voltage residential electrical projects,
following the Brazilian standard ABNT NBR 5410, for electricians, electrical technicians and students.

**Version 2 is being rewritten** in Laravel 13 with a layered, tested architecture (plan: #2). The
features arrive phase by phase (E1–E10). Done so far:

- the foundation: Laravel skeleton, Docker environment, quality gate, engineering standards;
- E1: exact physical quantities, with the unit converter at `/tools/unit-converter`;
- E2 and E3: the 24 calculators of 2015, as pages and as JSON at `/tools/calculators`;
- E4: accounts, with sign-up, sign-in, recovery and the profile;
- E5: packages, licences and the shop at `/shop`. A new account gets the Basic package for seven
  days, and every tool needs a licence that covers it.

## Run it

Requirements: Docker with Compose v2, and Node.js 22 for the front-end tooling and git hooks.

```bash
make setup   # dependencies and git hooks
make up      # app on http://localhost:8000, Mailpit on http://localhost:8025
make gate    # every CI check, one at a time
```

`docker compose up` alone also works on a fresh clone. Details in
[development-workflow.md](.context/docs/development-workflow.md).

## Documentation

- [Context index](.context/docs/README.md): overview, architecture, conventions, glossary, testing,
  security, tooling and technical debt. **Read [development-conventions.md](.context/docs/development-conventions.md)
  before changing anything.**
- [Architecture decision records](.context/docs/adr/README.md).
- [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).
- [Technical documentation of 2015](docs/technical-documentation-pt-BR.pdf) (in Portuguese): the
  functional reference for v2.

## v1: the 2015 final project

EletronTech started as the final project (TCC) of the IT technical course (Técnico em Informática) at
ETEC Doutora Ruth Cardoso, Centro Paula Souza (São Vicente, Brazil), presented in June 2015:
procedural PHP 5 with `mysql_*`, jQuery, KineticJS and a jQuery Mobile site.

The original code is kept exactly as submitted, with its full README:

- tag [`v1`](https://github.com/NicollasFrazao/eletrontech/tree/v1);
- branch [`legacy/v1`](https://github.com/NicollasFrazao/eletrontech/tree/legacy/v1).

The team: Gustavo Alves de Araújo, João Gabriel de Almindo Vasconcelos, Lucas Sérgio Denhei
Alexandre, Luiz Carlos Marcelino Junior and Nícollas Frazão.

## License

The code is under the [MIT License](LICENSE). The 2015 technical documentation in
[`docs/`](docs/technical-documentation-pt-BR.pdf) is the team's work and is not covered by it.
