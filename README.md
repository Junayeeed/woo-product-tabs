# Woo Product Tabs

![Version](https://img.shields.io/badge/version-1.1.0-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-5.0+-grey.svg)
![WooCommerce](https://img.shields.io/badge/WooCommerce-4.0+-purple.svg)
![License](https://img.shields.io/badge/license-GPLv2-green.svg)

**A lightweight, architecture-focused WooCommerce extension.**

Woo Product Tabs allows you to create custom content tabs on a per-product basis while generating **global, context-aware shortcodes** for use in your page builders (Elementor, Divi, Oxygen) or theme templates.

---

## ⚡ Key Features

* **Per-Product Data:** Add unique tabs (Title + Content) to specific products without cluttering others.
* **Dynamic Shortcode Registry:** Automatically registers global shortcodes based on your tab titles (e.g., `[product_specs]`, `[product_video]`).
* **Context-Aware Rendering:**
    * If Product A has a "Specs" tab, `[product_specs]` displays the content.
    * If Product B *does not* have a "Specs" tab, `[product_specs]` renders nothing (no empty HTML tags).
* **Zero Bloat:** No external CSS or JS on the frontend. Pure PHP logic.
* **Rich Content:** Supports HTML and other shortcodes within the tab content.

---

## 🚀 Installation

1.  Download the plugin `.zip` file.
2.  Go to your WordPress Dashboard: **Plugins > Add New > Upload Plugin**.
3.  Upload and **Activate**.
4.  Navigate to any WooCommerce product to begin.

---

## 📖 Usage Guide

### 1. Adding a Tab
1.  Edit any WooCommerce Product.
2.  Scroll down to the **Custom Product Tabs** meta box.
3.  Click **+ Add Tab**.
4.  Enter a Title (e.g., `Material Info`).
    * *The plugin will auto-generate a slug: `material_info`.*
    * *It will preview the shortcode: `[product_material_info]`.*
5.  Enter your content and **Update** the product.

### 2. Displaying the Content
To display this tab globally across your store layout:

1.  Copy the generated shortcode (e.g., `[product_material_info]`).
2.  Open your **Single Product Template** (Elementor, Oxygen, etc.).
3.  Add a **Shortcode Widget** and paste the code.

> **Note:** You only need to add the shortcode to your template once. It will dynamically check every product loaded to see if that specific tab data exists.

---

## ⚙️ Architecture

### How the Shortcodes Work
Unlike standard shortcodes, this plugin uses a **Global Indexing System**:

1.  **Save:** When you save a product with a tab named "Warranty", the plugin adds `warranty` to a global registry.
2.  **Register:** On page load, the plugin reads the registry and initializes `[product_warranty]`.
3.  **Render:** When the shortcode runs, it checks the **current post ID**.
    * `GET` meta `_mj_product_tabs_data`.
    * `FIND` slug `warranty`.
    * `RETURN` content or `FALSE`.

---

## 🤝 Contributing

Contributions are welcome. Please ensure you follow standard WordPress coding standards.

1.  Fork the repository.
2.  Create a feature branch.
3.  Submit a Pull Request.

---

## 📝 Author

**Muhammad Junayed**
* **Website:** [junayed.dev](https://junayed.dev)