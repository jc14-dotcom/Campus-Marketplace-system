# Campus Marketplace System

A campus-only second-hand marketplace where students can buy and sell pre-loved items and negotiate through a built-in messaging system.

Payment is performed outside the system.

---

# Current Technology Stack

Backend:
- Laravel

Frontend:
- Inertia.js
- Vite
- Blade / Vue

Database:
- SQLite (development)

Authentication:
- Laravel Breeze

---

# Current Project Status

Implemented:

- User authentication
- User profile management
- Basic controllers
- Inertia frontend structure

Not yet implemented:

- Marketplace database
- Messaging database
- RBAC permission system
- Student verification
- Wishlist
- Ratings
- Notifications
- Admin moderation

---

# Development Plan

This project must be implemented in phases.

DO NOT implement everything at once.

---

# Phase 1 — Database Foundation

Create core marketplace database tables.

Tables to create:

users (already exists)

products
product_images
categories

conversations
messages

wishlists

ratings

reports

student_verifications

notifications

roles
permissions

---

# Phase 2 — RBAC Implementation

Install RBAC package.

Recommended package:

spatie/laravel-permission

Steps:

1 Install package

composer require spatie/laravel-permission

2 Publish migrations

php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"

3 Run migrations

php artisan migrate

4 Create roles

Admin
Student
Moderator

5 Assign roles during registration

Default role = student

---

# Phase 3 — Product Marketplace

Update ProductController.

Features to implement:

Create Product
Edit Product
Delete Product
Browse Marketplace
Product Details

Database fields:

id
user_id
title
description
price
condition
status
category_id

Status values:

available
reserved
sold

---

# Phase 4 — Product Images

Allow multiple images per product.

Create table:

product_images

Fields:

id
product_id
image_path

Store images in:

storage/app/public/products

---

# Phase 5 — Messaging System

Implement messaging architecture.

Tables:

conversations

fields:

id
item_id
buyer_id
seller_id

messages

fields:

id
conversation_id
sender_id
message
is_read

Workflow:

Buyer opens product
Buyer clicks "Message Seller"
Conversation is created
Messages are stored in messages table

---

# Phase 6 — Real-time Chat

Implement WebSocket messaging.

Recommended tool:

Laravel Reverb

Install:

composer require laravel/reverb

Use events:

MessageSent event

Broadcast message to conversation channel.

---

# Phase 7 — Notification System

Use Laravel Notifications.

Notification triggers:

New message
Item wishlisted
New rating

Store notifications in database.

---

# Phase 8 — Wishlist System

Create table:

wishlists

Fields:

id
user_id
product_id

Users can save items.

---

# Phase 9 — Rating System

Create table:

ratings

Fields:

id
seller_id
buyer_id
rating
review

Allow buyers to rate sellers.

---

# Phase 10 — Student Verification

Create table:

student_verifications

Fields:

id
user_id
document_path
status
reviewed_by

Statuses:

pending
approved
rejected

Admin must approve uploaded student IDs.

---

# Phase 11 — Admin Panel

Admin capabilities:

Approve student verification
Remove suspicious items
Ban users
View reports

---

# Phase 12 — Reports System

Users can report items.

Table:

reports

Fields:

id
reporter_id
product_id
reason
status

---

# Phase 13 — Security

Add validation for:

Image uploads
Product creation
Messaging

Protect routes using middleware:

auth
verified
role

---

# Phase 14 — UI Improvements

Improve user interface:

Marketplace grid
Chat interface
Notification bell
User profile page

---

# Future Improvements

Smart search
Item recommendations
Seller reputation score
Analytics dashboard