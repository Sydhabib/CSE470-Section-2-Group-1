# CampusSphere - Smart Campus Logistics & Peer Catalog

CampusSphere is a web-based smart campus platform designed to streamline campus logistics, academic resource sharing, and student micro-services.

---

## 🚀 Sprint 1 Deliverables & Features

### Peer Resource & Textbook Catalog
* **Database Management:** Mysql integration via `campussphere_db`.
* **Resource Listing (`resources.php`):** Allows students to list unused textbooks, lab gear, and study materials with title, category, description, price, and owner contact details.
* **Database Integration:** Dynamically inserts and fetches listings directly from the MySQL database using optimized PHP queries.

---

## 🛠️ Tech Stack & Environment

* **Language:** PHP (Pure / Native PHP, no frameworks)
* **Frontend:** HTML5, CSS3, JavaScript
* **Database:** MySQL
* **Local Server:** XAMPP (Apache & MySQL)
* **Environment Path:** `D:\xampp\htdocs\campussphere`

---

## 📂 Project Structure

```text
campussphere/
├── controllers/      # Handlers for core logic
├── models/           # Database models and schema logic
├── views/            # UI components and templates
├── config.php        # Database connection configuration
├── index.php         # Primary application entry point
├── resources.php     # Peer Resource Catalog listing and submission page
├── LICENSE           # Project license
└── README.md         # Project overview and documentation
