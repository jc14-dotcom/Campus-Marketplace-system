Campus Marketplace System

A campus-only marketplace platform where students can sell and buy pre-loved items.
The system includes messaging for negotiation, but payments occur outside the platform.

This project is designed to follow industry-standard Laravel architecture and can be extended with AI-assisted development.

1. Technology Stack

Backend

Laravel

Frontend

Inertia.js

Vue 

Flowbite components (UI templates)

Real-time communication

Laravel Reverb WebSockets

Database

MySQL (production)

SQLite (development)

Authentication

Laravel Breeze

RBAC

Spatie Laravel Permission

2. System Architecture Overview

The system follows a layered architecture.

Client Layer
Browser UI
Flowbite components

Application Layer
Controllers
Middleware
Events
Listeners

Service Layer
Business logic

Domain Layer
Models
Policies

Data Layer
Repositories
Database

Infrastructure Layer
WebSockets
Notifications
File Storage

Flow Example

User sends message
→ Controller
→ Messaging Service
→ Store message in database
→ Broadcast event
→ WebSocket sends update
→ Receiver sees message instantly

3. Standard Laravel Folder Structure

The project must follow this structure.

app

Console
Events
Listeners

Http
Controllers
Middleware
Requests

Models

Notifications

Policies

Services

Providers

Example structure:

app

Events
MessageSent.php

Listeners
SendMessageNotification.php

Http
Controllers
Auth
Admin
ItemController.php
MessageController.php
ConversationController.php
WishlistController.php
RatingController.php
VerificationController.php

Middleware
RoleMiddleware.php
VerifiedStudent.php

Models
User.php
Item.php
ItemImage.php
Conversation.php
Message.php
Wishlist.php
Rating.php
StudentVerification.php
Report.php

Notifications
NewMessageNotification.php

Policies
ItemPolicy.php

Services
ItemService.php
MessagingService.php
NotificationService.php
VerificationService.php

Providers

4. Frontend Folder Structure

resources

views

layouts
app.blade.php

auth
login.blade.php
register.blade.php

marketplace

items
index.blade.php
create.blade.php
show.blade.php

chat
chat.blade.php

wishlist
index.blade.php

profile
profile.blade.php

admin
dashboard.blade.php
verifications.blade.php

js

chat.js
notifications.js
websocket.js

css

Flowbite components will be modified and refactored to match the marketplace features.

5. Routes Architecture

routes

web.php
api.php
channels.php

web.php handles:

marketplace browsing
product creation
chat interface
wishlist
profile

admin routes include:

verification approval
moderation
reports

6. Database Architecture

Core Tables

users
roles
permissions
model_has_roles
role_has_permissions

items
item_images
categories

conversations
messages

wishlists

ratings

reports

student_verifications

notifications

7. Database Schema

users

id
name
email
password
verification_status
created_at

verification_status values

pending
verified
rejected

roles

id
name

example roles

admin
student
moderator

permissions

id
name

examples

create item
edit item
delete item
send message
wishlist item
rate seller
moderate item
ban user

items

id
user_id
title
description
price
condition
status
category_id
created_at

status values

available
reserved
sold

item_images

id
item_id
image_path

conversations

id
item_id
buyer_id
seller_id
created_at

messages

id
conversation_id
sender_id
message
is_read
created_at

wishlists

id
user_id
item_id

ratings

id
seller_id
buyer_id
rating
review

reports

id
reporter_id
item_id
reason
status

student_verifications

id
user_id
document_path
document_type
status
reviewed_by
created_at

status values

pending
approved
rejected

8. RBAC Architecture

RBAC will be implemented using Spatie Laravel Permission.

Roles

Admin
Student
Moderator

Permissions examples

create item
edit own item
delete own item
send message
wishlist item
rate seller
report item
moderate item
ban user

Default role during registration

student

9. Messaging Architecture

Messaging uses conversation-based design.

Conversation

buyer
seller
item

Messages belong to conversation.

Messaging flow

Buyer opens item
Buyer clicks "Message Seller"
Conversation is created
Messages are saved
WebSocket broadcasts message

10. WebSocket Architecture

WebSocket server

Laravel Reverb

Event

MessageSent

Broadcast channel

chat.{conversation_id}

Frontend listens via Laravel Echo.

11. Notification System

Notifications use Laravel notification system.

Triggers

New message
Item wishlisted
New rating

Notification channels

database
broadcast

12. Student Verification System

Users upload student documents.

Verification flow

User uploads student ID
Status = pending

Admin reviews document

Admin approves or rejects

User becomes verified

Verified users receive a badge.

13. Admin System

Admin dashboard features

Approve student verification
Remove suspicious items
Ban users
View reports

14. Development Phases

Phase 1

Authentication
RBAC setup
Student verification

Phase 2

Product marketplace CRUD
Image uploads

Phase 3

Messaging system
Conversation database

Phase 4

Real-time chat using WebSockets
Notification system

Phase 5

Wishlist system
Ratings system

Phase 6

Reports system
Admin moderation

15. UI Development

Flowbite components will serve as base templates.

They must be modified to implement:

Marketplace grid
Chat interface
Notification bell
Wishlist UI
Admin dashboard

16. Future Improvements

Smart search
Item recommendations
Seller reputation score
Analytics dashboard
Mobile optimization