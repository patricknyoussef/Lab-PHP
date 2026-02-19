# 📚 API REST - Gestion de Livres

API REST en PHP pour gérer une bibliothèque de livres avec les opérations CRUD.

## 🚀 Lancer le projet

```bash
cd e89_lab1/api
php -S localhost:8000
```

L'API est maintenant accessible sur `http://localhost:8000`.

---

## 🔌 Endpoints

| Méthode | URL | Description | Status |
|---------|-----|-------------|--------|
| `GET` | `/index.php` | Lister tous les livres | 200 |
| `GET` | `/index.php/{id}` | Récupérer un livre | 200 / 404 |
| `POST` | `/index.php` | Créer un livre | 201 / 400 |
| `PUT` | `/index.php/{id}` | Modifier un livre | 200 / 400 / 404 |
| `DELETE` | `/index.php/{id}` | Supprimer un livre | 200 / 404 |

---

## 📝 Exemples cURL

### Créer un livre
```bash
curl -X POST http://localhost:8000/index.php \
  -H "Content-Type: application/json" \
  -d '{"title":"Clean Code","author":"Robert C. Martin","isbn":"978-0132350884","year":2008}'
```

### Lister tous les livres
```bash
curl http://localhost:8000/index.php
```

### Récupérer un livre par ID
```bash
curl http://localhost:8000/index.php/1
```

### Mettre à jour un livre
```bash
curl -X PUT http://localhost:8000/index.php/1 \
  -H "Content-Type: application/json" \
  -d '{"title":"Clean Code - Updated"}'
```

### Supprimer un livre
```bash
curl -X DELETE http://localhost:8000/index.php/1
```

---

## 🔍 Fonctionnalités bonus

### Filtrage par auteur ou année
```bash
curl "http://localhost:8000/index.php?author=Martin"
curl "http://localhost:8000/index.php?year=2008"
```

### Recherche globale
```bash
curl "http://localhost:8000/index.php?search=clean"
```

### Tri
```bash
curl "http://localhost:8000/index.php?sort=title&order=asc"
curl "http://localhost:8000/index.php?sort=year&order=desc"
```

### Pagination
```bash
curl "http://localhost:8000/index.php?page=1&limit=10"
```

---

## 📁 Structure du projet

```
e89_lab1/
├── api/
│   ├── index.php           # Point d'entrée et routing
│   ├── BookController.php  # Gestion des requêtes
│   ├── BookModel.php       # Accès aux données
│   └── .htaccess          # Réécriture d'URL
├── data/
│   └── books.json         # Stockage (créé automatiquement)
└── README.md
```

## ✅ Validation

- **title** : Obligatoire, non vide (POST)
- **author** : Obligatoire, non vide (POST)
- **isbn** : Optionnel, 10-17 caractères (chiffres et tirets)
- **year** : Optionnel, entre 1000 et l'année actuelle
