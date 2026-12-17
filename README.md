# KayuWorks — Web-Based Ordering System

A web-based ordering and management system built for **KayuWorks**, a small-scale traditional woodworking workshop in Sungai Besi, Kuala Lumpur specializing in handmade *rehal* and wooden furniture.

The system replaces manual order handling, inconsistent pricing, and informal communication (such as Facebook comments and personal messages) with a single browser-based platform tailored for both customers and a solo craftsman.

**Live Demo:** `http://kayuworks.kesug.com`

---

## Key Features

### Customer Side
- **Account Management:** Customer registration, role-based login, and editable profile details (name, email, phone number, shipping address).
- **Customer Dashboard:** At-a-glance summary of orders in progress, completed orders, and total amount spent, plus quick-action shortcuts.
- **Product Catalog:** Browse handcrafted wooden items with descriptions, pricing, stock availability, quantity selection, *Add to Cart*, and *Buy Now*.
- **Custom Rehal Configurator:** Select base size, wood material, and optional name engraving with automatic real-time price calculation before submitting a custom request.
- **Shopping Cart & Checkout:** Adjust item quantities, remove items, review subtotal and shipping fee, confirm delivery details, and place orders (Cash on Delivery).
- **Order Tracking (`My Orders`):** Filter orders by status (*To Ship*, *To Receive*, *Completed*, *Cancelled*), view order reference numbers, and jump directly to seller chat.
- **Built-in Chat:** Message the admin directly with timestamps and full conversation history.

### Admin / Craftsman Side
- **Admin Dashboard:** High-level overview of total sales, pending orders, unread customer messages, and a recent orders report table.
- **Inventory Management:** Add, edit, and delete catalog products while tracking stock quantities and pricing.
- **Orders Management:** Review all standard customer orders with color-coded status badges and update fulfillment status (*Processing*, *Paid*, *Shipped*, *Delivered*).
- **Custom Requests:** Review personalized *rehal* specifications (base size, wood type, engraving text) and manage request workflow.
- **Customer Messages:** Split-pane messaging interface to view conversations and reply to customer inquiries.

---

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Local Development:** XAMPP
- **Methodology:** Rapid Application Development (RAD)

---

## Database Schema

The MySQL database (`kayuworks_db`) uses 7 relational tables:
- `tbl_user` — Customer and admin accounts, credentials, contact info, and role (`Admin` / `Customer`)
- `tbl_product` — Product listings, descriptions, prices, categories, stock levels, and image paths
- `tbl_cart` — Temporary shopping cart items linked to users and products
- `tbl_order` — Standard and custom order records, amounts, dates, and fulfillment status
- `tbl_custom_order` — Custom *rehal* specifications (`size_label`, `wood_label`, `engraving_text`, `total_amount`, `status`)
- `tbl_chat` — Direct messages between customers and admin with timestamps
- `tbl_feedback` — Feedback table schema

---

## Getting Started (Local Setup)

1. Clone this repository into your XAMPP `htdocs` directory:
   ```bash
   git clone [https://github.com/](https://github.com/)<your-username>/<your-repo-name>.git
   ```
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin**, create a database named `kayuworks_db`, and import your `.sql` file.
4. Update the database credentials in your connection file (e.g., `db_connect.php`) to match your local environment.
5. Open `http://localhost/<folder-name>` in your browser.

---

## Future Improvements

- Online payment gateway integration (e.g., FPX / Stripe)
- Automated order status notifications (Email / WhatsApp)
- Sales analytics and reporting dashboard
- Enhanced security features and multi-staff access
- Mobile app support and product recommendations

---

## Project Context

Developed as a Final Year Project (Diploma of Computer Science, Universiti Malaysia Pahang Al-Sultan Abdullah) by **Muhammad Zarif bin Zahari**.
