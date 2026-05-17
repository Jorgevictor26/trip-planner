# Trip Planner API

Documentacao oficial para integracao do frontend Angular 17 com a API Laravel do sistema de planeamento de viagens.

## 1. Introducao

A Trip Planner API permite gerir viagens, atividades, orcamentos, checklist, dados externos de destino e exportacoes em PDF/CSV.

Stack principal:

- Laravel 11
- Laravel Sanctum para autenticacao por Bearer Token
- MySQL
- Angular 17 no frontend
- barryvdh/laravel-dompdf para exportacao PDF
- OpenWeatherMap para clima
- OpenTripMap para locais de interesse

Todas as respostas da API usam JSON, exceto endpoints de exportacao de ficheiros.

## 2. Base URL

Ambiente local:

```text
http://127.0.0.1:8001/api
```

Exemplo:

```text
GET http://127.0.0.1:8001/api/trips
```

## 3. Autenticacao

A API usa Laravel Sanctum com tokens pessoais. Depois de `POST /register` ou `POST /login`, o backend retorna um `token`.

O frontend deve guardar o token de forma segura no cliente e envia-lo em todas as rotas protegidas usando o header:

```http
Authorization: Bearer TOKEN
```

Exemplo:

```http
Authorization: Bearer 1|xYz...
```

Rotas publicas:

- `POST /register`
- `POST /login`

Todas as outras rotas exigem autenticacao com `auth:sanctum`.

## 4. Headers Padrao

Para requests JSON:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer TOKEN
```

Para downloads, usar `Accept: application/json` e `Authorization`. O `Content-Type` do request normalmente nao e necessario em `GET`.

## 5. Modelos de Dados

### User

```json
{
  "id": 1,
  "name": "Maria Silva",
  "email": "maria@example.com",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z"
}
```

Campos:

- `id`: number
- `name`: string, max 100
- `email`: string, email, max 100, unico
- `language`: nao persistido na implementacao atual
- `theme`: nao persistido na implementacao atual
- `created_at`: datetime ISO 8601
- `updated_at`: datetime ISO 8601

Nota: as respostas atuais de autenticacao retornam apenas `id`, `name` e `email`.

### Trip

```json
{
  "id": 1,
  "user_id": 1,
  "name": "Ferias em Lisboa",
  "destination": "Lisboa",
  "destination_lat": "38.7223000",
  "destination_lng": "-9.1393000",
  "start_date": "2026-06-01",
  "end_date": "2026-06-10",
  "description": "Viagem de verao",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z"
}
```

Campos:

- `id`: number
- `user_id`: number
- `name`: string, max 150
- `destination`: string, max 150
- `destination_lat`: number decimal ou null
- `destination_lng`: number decimal ou null
- `start_date`: date, formato `YYYY-MM-DD`
- `end_date`: date, formato `YYYY-MM-DD`, deve ser maior ou igual a `start_date`
- `description`: string ou null
- `created_at`: datetime ISO 8601
- `updated_at`: datetime ISO 8601

### Activity

```json
{
  "id": 1,
  "trip_id": 1,
  "title": "Visitar Torre de Belem",
  "description": "Chegar cedo para evitar filas",
  "activity_date": "2026-06-02",
  "sort_order": 1,
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z"
}
```

Campos:

- `id`: number
- `trip_id`: number
- `title`: string, max 150
- `description`: string ou null
- `activity_date`: date, formato `YYYY-MM-DD`
- `sort_order`: integer
- `created_at`: datetime ISO 8601
- `updated_at`: datetime ISO 8601

### Budget

```json
{
  "id": 1,
  "trip_id": 1,
  "total_amount": "2500.00",
  "currency": "EUR",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z",
  "budget_categories": []
}
```

Campos:

- `id`: number
- `trip_id`: number
- `total_amount`: decimal, minimo 0
- `currency`: string, max 10

### BudgetCategory

```json
{
  "id": 1,
  "budget_id": 1,
  "name": "Hotel",
  "planned_amount": "800.00",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z"
}
```

Campos:

- `id`: number
- `budget_id`: number
- `name`: string, max 100
- `planned_amount`: decimal, minimo 0

### Checklist

```json
{
  "id": 1,
  "trip_id": 1,
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z",
  "checklist_items": []
}
```

Campos:

- `id`: number
- `trip_id`: number

### ChecklistItem

```json
{
  "id": 1,
  "checklist_id": 1,
  "label": "Passaporte",
  "is_checked": false,
  "sort_order": 1,
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z"
}
```

Campos:

- `id`: number
- `checklist_id`: number
- `label`: string, max 200
- `is_checked`: boolean
- `sort_order`: integer

## 6. Relationships

- `User` hasMany `Trips`
- `Trip` hasMany `Activities`
- `Trip` hasOne `Budget`
- `Trip` hasOne `Checklist`
- `Budget` hasMany `BudgetCategories`
- `Checklist` hasMany `ChecklistItems`

Ao criar uma viagem, a API tambem cria automaticamente:

- um `Budget` com `total_amount = 0` e `currency = EUR`
- um `Checklist`
- itens padrao de checklist: Passaporte, Visto, Seguro viagem, Vacinas, Cambio, Adaptador de tomada, Medicamentos, Carregador

## 7. Endpoints

### AUTH

#### POST /register

Cria um utilizador e retorna um token Sanctum.

Autenticacao: nao requerida.

Body:

```json
{
  "name": "Maria Silva",
  "email": "maria@example.com",
  "password": "password123"
}
```

Validacoes:

- `name`: obrigatorio, string, max 100
- `email`: obrigatorio, email, max 100, unico
- `password`: obrigatorio, string, min 8

Response `201`:

```json
{
  "user": {
    "id": 1,
    "name": "Maria Silva",
    "email": "maria@example.com"
  },
  "token": "1|plain-text-token"
}
```

Possiveis erros: `422`.

#### POST /login

Autentica um utilizador existente.

Autenticacao: nao requerida.

Body:

```json
{
  "email": "maria@example.com",
  "password": "password123"
}
```

Response `200`:

```json
{
  "user": {
    "id": 1,
    "name": "Maria Silva",
    "email": "maria@example.com"
  },
  "token": "1|plain-text-token"
}
```

Erro `401`:

```json
{
  "message": "Credenciais inválidas"
}
```

Possiveis erros: `401`, `422`.

#### POST /logout

Revoga o token atual.

Autenticacao: requerida.

Body: nenhum.

Response `200`:

```json
{
  "message": "Logout efetuado com sucesso"
}
```

Possiveis erros: `401`.

#### GET /me

Retorna o utilizador autenticado.

Autenticacao: requerida.

Response `200`:

```json
{
  "id": 1,
  "name": "Maria Silva",
  "email": "maria@example.com"
}
```

Possiveis erros: `401`.

#### PUT /me

Estado na implementacao atual: nao implementado nas rotas da API. Se chamado, deve retornar `404`.

Recomendacao para o frontend: nao consumir este endpoint ate ser adicionado ao backend.

### TRIPS

#### GET /trips

Lista as viagens do utilizador autenticado, ordenadas por `start_date` decrescente.

Autenticacao: requerida.

Query params: nenhum.

Response `200`:

```json
[
  {
    "id": 1,
    "name": "Ferias em Lisboa",
    "destination": "Lisboa",
    "start_date": "2026-06-01",
    "end_date": "2026-06-10",
    "description": "Viagem de verao",
    "activities_count": 3
  }
]
```

Possiveis erros: `401`.

#### POST /trips

Cria uma viagem.

Autenticacao: requerida.

Body:

```json
{
  "name": "Ferias em Lisboa",
  "destination": "Lisboa",
  "destination_lat": 38.7223,
  "destination_lng": -9.1393,
  "start_date": "2026-06-01",
  "end_date": "2026-06-10",
  "description": "Viagem de verao"
}
```

Validacoes:

- `name`: obrigatorio, string, max 150
- `destination`: obrigatorio, string, max 150
- `start_date`: obrigatorio, date
- `end_date`: obrigatorio, date, maior ou igual a `start_date`
- `description`: opcional, string ou null
- `destination_lat`: opcional, numeric ou null
- `destination_lng`: opcional, numeric ou null

Response `201`:

```json
{
  "id": 1,
  "user_id": 1,
  "name": "Ferias em Lisboa",
  "destination": "Lisboa",
  "destination_lat": "38.7223000",
  "destination_lng": "-9.1393000",
  "start_date": "2026-06-01",
  "end_date": "2026-06-10",
  "description": "Viagem de verao",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z",
  "activities": [],
  "budget": {
    "id": 1,
    "trip_id": 1,
    "total_amount": "0.00",
    "currency": "EUR",
    "budget_categories": []
  },
  "checklist": {
    "id": 1,
    "trip_id": 1,
    "checklist_items": [
      {
        "id": 1,
        "checklist_id": 1,
        "label": "Passaporte",
        "is_checked": false,
        "sort_order": 1
      }
    ]
  }
}
```

Possiveis erros: `401`, `422`.

#### GET /trips/{id}

Retorna uma viagem completa com atividades, orcamento e checklist.

Autenticacao: requerida.

Response `200`:

```json
{
  "id": 1,
  "user_id": 1,
  "name": "Ferias em Lisboa",
  "destination": "Lisboa",
  "start_date": "2026-06-01",
  "end_date": "2026-06-10",
  "description": "Viagem de verao",
  "activities": [],
  "budget": {
    "id": 1,
    "trip_id": 1,
    "total_amount": "2500.00",
    "currency": "EUR",
    "budget_categories": []
  },
  "checklist": {
    "id": 1,
    "trip_id": 1,
    "checklist_items": []
  }
}
```

Possiveis erros: `401`, `403`, `404`.

#### PUT /trips/{id}

Atualiza parcialmente uma viagem.

Autenticacao: requerida.

Body: todos os campos sao opcionais, mas campos enviados devem respeitar validacoes.

```json
{
  "name": "Lisboa e Porto",
  "start_date": "2026-06-02",
  "end_date": "2026-06-12"
}
```

Regra importante: depois de combinar os valores atuais com os enviados, `start_date` nao pode ser maior que `end_date`.

Erro especifico `422`:

```json
{
  "message": "A data de início não pode ser maior que a data de fim."
}
```

Response `200`:

```json
{
  "id": 1,
  "user_id": 1,
  "name": "Lisboa e Porto",
  "destination": "Lisboa",
  "start_date": "2026-06-02",
  "end_date": "2026-06-12",
  "description": "Viagem de verao"
}
```

Possiveis erros: `401`, `403`, `404`, `422`.

#### DELETE /trips/{id}

Elimina uma viagem e os seus dados relacionados por cascade.

Autenticacao: requerida.

Response `200`:

```json
{
  "message": "Viagem eliminada com sucesso"
}
```

Possiveis erros: `401`, `403`, `404`.

### ACTIVITIES

#### GET /trips/{trip}/activities

Lista atividades de uma viagem, ordenadas por `activity_date` e `sort_order`.

Autenticacao: requerida.

Response `200`:

```json
[
  {
    "id": 1,
    "trip_id": 1,
    "title": "Visitar Torre de Belem",
    "description": "Chegar cedo",
    "activity_date": "2026-06-02",
    "sort_order": 1,
    "created_at": "2026-05-17T18:00:00.000000Z",
    "updated_at": "2026-05-17T18:00:00.000000Z"
  }
]
```

Possiveis erros: `401`, `403`, `404`.

#### POST /trips/{trip}/activities

Cria uma atividade.

Autenticacao: requerida.

Body:

```json
{
  "title": "Visitar Torre de Belem",
  "description": "Chegar cedo",
  "activity_date": "2026-06-02",
  "sort_order": 1
}
```

Validacoes:

- `title`: obrigatorio, string, max 150
- `activity_date`: obrigatorio, date
- `description`: opcional, string ou null
- `sort_order`: opcional, integer ou null

Response `201`: objeto `Activity`.

Possiveis erros: `401`, `403`, `404`, `422`.

#### PUT /trips/{trip}/activities/{activity}

Atualiza parcialmente uma atividade.

Autenticacao: requerida.

Body:

```json
{
  "title": "Torre de Belem e Mosteiro dos Jeronimos",
  "sort_order": 2
}
```

Response `200`: objeto `Activity` atualizado.

Possiveis erros: `401`, `403`, `404`, `422`.

#### DELETE /trips/{trip}/activities/{activity}

Elimina uma atividade.

Autenticacao: requerida.

Response `200`:

```json
{
  "message": "Atividade eliminada"
}
```

Possiveis erros: `401`, `403`, `404`.

### BUDGET

#### GET /trips/{trip}/budget

Retorna o orcamento da viagem com categorias. Se nao existir, a API cria um budget default.

Autenticacao: requerida.

Response `200`:

```json
{
  "id": 1,
  "trip_id": 1,
  "total_amount": "2500.00",
  "currency": "EUR",
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z",
  "budget_categories": [
    {
      "id": 1,
      "budget_id": 1,
      "name": "Hotel",
      "planned_amount": "800.00"
    }
  ]
}
```

Possiveis erros: `401`, `403`, `404`.

#### PUT /trips/{trip}/budget

Atualiza parcialmente o orcamento.

Autenticacao: requerida.

Body:

```json
{
  "total_amount": 2500,
  "currency": "EUR"
}
```

Validacoes:

- `total_amount`: opcional, numeric, min 0
- `currency`: opcional, string, max 10

Response `200`: objeto `Budget` com `budget_categories`.

Possiveis erros: `401`, `403`, `404`, `422`.

#### POST /trips/{trip}/budget/categories

Cria uma categoria de orcamento.

Autenticacao: requerida.

Body:

```json
{
  "name": "Hotel",
  "planned_amount": 800
}
```

Validacoes:

- `name`: obrigatorio, string, max 100
- `planned_amount`: obrigatorio, numeric, min 0

Response `201`: objeto `BudgetCategory`.

Possiveis erros: `401`, `403`, `404`, `422`.

#### PUT /trips/{trip}/budget/categories/{category}

Atualiza parcialmente uma categoria de orcamento.

Autenticacao: requerida.

Body:

```json
{
  "planned_amount": 900
}
```

Response `200`: objeto `BudgetCategory` atualizado.

Possiveis erros: `401`, `403`, `404`, `422`.

#### DELETE /trips/{trip}/budget/categories/{category}

Elimina uma categoria de orcamento.

Autenticacao: requerida.

Response `200`:

```json
{
  "message": "Categoria eliminada"
}
```

Possiveis erros: `401`, `403`, `404`.

### CHECKLIST

#### GET /trips/{trip}/checklist

Retorna o checklist da viagem com itens ordenados por `sort_order`. Se nao existir, a API cria um checklist default.

Autenticacao: requerida.

Response `200`:

```json
{
  "id": 1,
  "trip_id": 1,
  "created_at": "2026-05-17T18:00:00.000000Z",
  "updated_at": "2026-05-17T18:00:00.000000Z",
  "checklist_items": [
    {
      "id": 1,
      "checklist_id": 1,
      "label": "Passaporte",
      "is_checked": false,
      "sort_order": 1
    }
  ]
}
```

Possiveis erros: `401`, `403`, `404`.

#### POST /trips/{trip}/checklist/items

Cria um item de checklist.

Autenticacao: requerida.

Body:

```json
{
  "label": "Comprar adaptador",
  "sort_order": 9
}
```

Validacoes:

- `label`: obrigatorio, string, max 200
- `sort_order`: opcional, integer ou null

Response `201`: objeto `ChecklistItem` com `is_checked = false`.

Possiveis erros: `401`, `403`, `404`, `422`.

#### PUT /trips/{trip}/checklist/items/{item}

Atualiza parcialmente um item de checklist.

Autenticacao: requerida.

Body:

```json
{
  "label": "Comprar adaptador universal",
  "is_checked": true
}
```

Validacoes:

- `label`: opcional, string ou null, max 200
- `is_checked`: opcional, boolean ou null

Response `200`: objeto `ChecklistItem` atualizado.

Possiveis erros: `401`, `403`, `404`, `422`.

#### DELETE /trips/{trip}/checklist/items/{item}

Elimina um item de checklist.

Autenticacao: requerida.

Response `200`:

```json
{
  "message": "Item eliminado"
}
```

Possiveis erros: `401`, `403`, `404`.

### DESTINATION APIs

#### GET /destination/weather?lat=&lng=

Retorna clima atual para coordenadas.

Autenticacao: requerida.

Query params:

- `lat`: obrigatorio, numeric
- `lng`: obrigatorio, numeric

Exemplo:

```text
GET /destination/weather?lat=38.7223&lng=-9.1393
```

Response `200`:

```json
{
  "city": "Lisbon",
  "temp": 24.5,
  "feels_like": 24.1,
  "condition": "Clear",
  "description": "ceu limpo",
  "humidity": 62,
  "wind_speed": 3.4,
  "icon_url": "https://openweathermap.org/img/wn/01d@2x.png"
}
```

Servico externo: OpenWeatherMap.

Possiveis erros: `401`, `422`, `503`.

Erro `503`:

```json
{
  "message": "Serviço temporariamente indisponível"
}
```

#### GET /destination/places?query=&type=

Retorna ate 6 locais relacionados com o destino pesquisado.

Autenticacao: requerida.

Query params:

- `query`: obrigatorio, string. Exemplo: `Lisboa`
- `type`: obrigatorio. Valores aceites:
  - `tourist_attraction`
  - `restaurant`
  - `lodging`

Exemplo:

```text
GET /destination/places?query=Lisboa&type=tourist_attraction
```

Response `200`:

```json
[
  {
    "name": "Torre de Belem",
    "address": "Lisboa, Portugal",
    "rating": null,
    "user_ratings_total": null,
    "photo_url": null,
    "place_id": "W123456"
  }
]
```

Mapeamento interno de tipos:

- `tourist_attraction` -> `interesting_places`
- `restaurant` -> `restaurants`
- `lodging` -> `hotels`

Servico externo: OpenTripMap.

Possiveis erros: `401`, `422`, `503`.

### EXPORTACAO

#### GET /trips/{trip}/export/pdf

Gera e descarrega o PDF da viagem.

Autenticacao: requerida.

Response `200`:

- Body: binario PDF valido
- `Content-Type: application/pdf`
- `Content-Disposition: attachment; filename="trip.pdf"`
- `Access-Control-Expose-Headers: Content-Disposition`

Possiveis erros: `401`, `403`, `404`, `503`.

Erro `503`:

```json
{
  "message": "Erro ao gerar PDF"
}
```

Angular:

```ts
this.http.get(`${apiUrl}/trips/${tripId}/export/pdf`, {
  observe: 'response',
  responseType: 'blob'
}).subscribe(response => {
  const blob = response.body as Blob;
  const disposition = response.headers.get('Content-Disposition');
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  a.download = 'trip.pdf';
  a.click();

  URL.revokeObjectURL(url);
});
```

#### GET /trips/{trip}/export/csv

Gera e descarrega um CSV da viagem.

Autenticacao: requerida.

Response `200`:

- Body: ficheiro CSV
- `Content-Type: text/csv`
- `Content-Disposition: attachment; filename="viagem-{nome}.csv"`
- `Access-Control-Expose-Headers: Content-Disposition`

Possiveis erros: `401`, `403`, `404`.

Angular:

```ts
this.http.get(`${apiUrl}/trips/${tripId}/export/csv`, {
  observe: 'response',
  responseType: 'blob'
}).subscribe(response => {
  const blob = response.body as Blob;
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  a.download = 'trip.csv';
  a.click();

  URL.revokeObjectURL(url);
});
```

## 8. HTTP Status Codes

- `200 OK`: request concluido com sucesso.
- `201 Created`: recurso criado com sucesso.
- `401 Unauthorized`: token ausente, invalido ou expirado.
- `403 Forbidden`: utilizador autenticado nao e dono do recurso.
- `404 Not Found`: rota ou recurso nao encontrado.
- `422 Unprocessable Entity`: erro de validacao.
- `503 Service Unavailable`: erro temporario em servico externo ou geracao de PDF.

## 9. Formato de Erros

Formato geral:

```json
{
  "message": "Erro",
  "errors": {}
}
```

Erro de validacao Laravel `422`:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  }
}
```

Erros customizados usados pela API:

```json
{
  "message": "Não autorizado"
}
```

```json
{
  "message": "Recurso nao encontrado"
}
```

```json
{
  "message": "Serviço temporariamente indisponível"
}
```

```json
{
  "message": "Erro ao gerar PDF"
}
```

## 10. Notas para Angular

### HttpInterceptor

Recomendado adicionar automaticamente os headers padrao em requests autenticados.

```ts
import { HttpInterceptorFn } from '@angular/common/http';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const token = localStorage.getItem('auth_token');

  const headers: Record<string, string> = {
    Accept: 'application/json'
  };

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const cloned = req.clone({ setHeaders: headers });

  return next(cloned);
};
```

### Guardar token

Fluxo recomendado:

1. `POST /login` ou `POST /register`
2. Guardar `token`
3. Enviar `Authorization: Bearer TOKEN` nos requests protegidos
4. Em `POST /logout`, remover token local depois da resposta

Exemplo:

```ts
localStorage.setItem('auth_token', response.token);
```

### Downloads

Para PDF e CSV, usar sempre:

```ts
{
  observe: 'response',
  responseType: 'blob'
}
```

Isto permite:

- receber o ficheiro como `Blob`
- ler `Content-Disposition`
- extrair nome do ficheiro quando necessario
- iniciar download no browser

### Datas

Enviar datas no formato:

```text
YYYY-MM-DD
```

Exemplo:

```json
{
  "start_date": "2026-06-01",
  "end_date": "2026-06-10"
}
```

### Numeros decimais

Valores monetarios e coordenadas podem ser retornados como string pelo Laravel/MySQL em alguns cenarios. O frontend deve converter para `number` quando precisar calcular:

```ts
const total = Number(budget.total_amount);
```

### Ownership

Todas as rotas aninhadas validam que a viagem pertence ao utilizador autenticado. Se o recurso pertencer a outro utilizador, a API retorna `403`.

### CORS e Content-Disposition

Os endpoints de exportacao expõem explicitamente:

```http
Access-Control-Expose-Headers: Content-Disposition
```

Assim o Angular consegue ler:

```ts
response.headers.get('Content-Disposition');
```
