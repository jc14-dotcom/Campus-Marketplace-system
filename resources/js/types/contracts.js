export const normalizeProduct = (product = {}) => ({
    id: Number(product.id || 0),
    name: String(product.name || ''),
    description: String(product.description || ''),
    price: Number(product.price || 0),
    currency: String(product.currency || 'PHP'),
    category: String(product.category || 'All'),
    condition: String(product.condition || ''),
    status: String(product.status || ''),
    createdAt: String(product.createdAt || ''),
    image: String(product.image || ''),
    images: Array.isArray(product.images) ? product.images.map((item) => String(item || '')) : [],
    isSaved: Boolean(product.isSaved || false),
    url: String(product.url || '#'),
    seller: {
        id: Number(product?.seller?.id || 0),
        name: String(product?.seller?.name || 'Seller'),
        avatar: String(product?.seller?.avatar || '/images/avatar-default.svg'),
        profileUrl: String(product?.seller?.profileUrl || ''),
        averageRating: Number(product?.seller?.averageRating || 0),
        reviewsCount: Number(product?.seller?.reviewsCount || 0),
    },
});

export const normalizeSeller = (seller = {}) => ({
    id: Number(seller.id || 0),
    name: String(seller.name || 'Seller'),
    role: String(seller.role || 'Seller'),
    avatar: String(seller.avatar || '/images/avatar-default.svg'),
    isFollowing: Boolean(seller.isFollowing || false),
    followersCount: Number(seller.followersCount || 0),
    productsCount: Number(seller.productsCount || 0),
    averageRating: Number(seller.averageRating || 0),
    reviewsCount: Number(seller.reviewsCount || 0),
    profileUrl: String(seller.profileUrl || ''),
    isOwnProfile: Boolean(seller.isOwnProfile || false),
    canFollow: seller.canFollow !== undefined ? Boolean(seller.canFollow) : true,
    canMessage: seller.canMessage !== undefined ? Boolean(seller.canMessage) : true,
    blockedByMe: Boolean(seller.blockedByMe || false),
    blockedBySeller: Boolean(seller.blockedBySeller || false),
    defaultInquiryProductId: seller.defaultInquiryProductId != null
        ? Number(seller.defaultInquiryProductId)
        : null,
});

export const normalizeMessage = (message = {}) => ({
    id: Number(message.id || Date.now()),
    senderId: Number(message.senderId || 0),
    senderName: String(message.senderName || 'User'),
    text: String(message.text || ''),
    replyToMessageId: message.replyToMessageId != null ? Number(message.replyToMessageId) : null,
    repliedMessage: message.repliedMessage
        ? {
            id: Number(message.repliedMessage.id || 0),
            senderId: Number(message.repliedMessage.senderId || 0),
            senderName: String(message.repliedMessage.senderName || 'User'),
            text: String(message.repliedMessage.text || ''),
            hasAttachments: Boolean(message.repliedMessage.hasAttachments || false),
            attachmentPreview: message.repliedMessage.attachmentPreview
                ? {
                    name: String(message.repliedMessage.attachmentPreview.name || 'Attachment'),
                    url: String(message.repliedMessage.attachmentPreview.url || '#'),
                    isImage: Boolean(message.repliedMessage.attachmentPreview.isImage || false),
                }
                : null,
        }
        : null,
    status: String(message.status || 'Delivered'),
    reactionEmoji: String(message.reactionEmoji || ''),
    reaction: message.reaction
        ? {
            emoji: String(message.reaction.emoji || ''),
            userId: Number(message.reaction.userId || 0),
        }
        : null,
    reactions: Array.isArray(message.reactions)
        ? message.reactions.map((reaction) => ({
            emoji: String(reaction?.emoji || ''),
            userId: Number(reaction?.userId || 0),
            userName: String(reaction?.userName || ''),
            userAvatar: String(reaction?.userAvatar || ''),
        }))
        : [],
    createdAt: String(message.createdAt || new Date().toISOString()),
    avatar: String(message.avatar || '/images/avatar-default.svg'),
    attachments: Array.isArray(message.attachments)
        ? message.attachments.map((attachment) => ({
            id: Number(attachment.id || Date.now()),
            name: String(attachment.name || 'Attachment'),
            url: String(attachment.url || '#'),
            mimeType: String(attachment.mimeType || 'application/octet-stream'),
            sizeKb: Number(attachment.sizeKb || 0),
            isImage: Boolean(attachment.isImage || false),
                isAudio: Boolean(attachment.isAudio || false),
        }))
        : [],
});

export const normalizeConversation = (conversation = {}) => ({
    id: Number(conversation.id || 0),
    partnerId: Number(conversation.partnerId || 0),
    partnerEmail: String(conversation.partnerEmail || ''),
    blockedByMe: Boolean(conversation.blockedByMe || false),
    blockedByOther: Boolean(conversation.blockedByOther || false),
    title: String(conversation.title || 'Conversation'),
    subtitle: String(conversation.subtitle || ''),
    lastMessage: String(conversation.lastMessage || ''),
    lastMessageAt: String(conversation.lastMessageAt || ''),
    unreadCount: Number(conversation.unreadCount || 0),
    avatar: String(conversation.avatar || '/images/avatar-default.svg'),
    rating: {
        canRateSeller: Boolean(conversation?.rating?.canRateSeller || false),
        alreadyRated: Boolean(conversation?.rating?.alreadyRated || false),
        reason: String(conversation?.rating?.reason || ''),
        sellerId: Number(conversation?.rating?.sellerId || 0),
        sellerAverage: Number(conversation?.rating?.sellerAverage || 0),
        sellerReviewsCount: Number(conversation?.rating?.sellerReviewsCount || 0),
        userRating: conversation?.rating?.userRating
            ? {
                rating: Number(conversation.rating.userRating.rating || 0),
                comment: String(conversation.rating.userRating.comment || ''),
                createdAt: String(conversation.rating.userRating.createdAt || ''),
            }
            : null,
    },
    messagesLoaded: Boolean(conversation.messagesLoaded || false),
    hasMoreMessages: Boolean(conversation.hasMoreMessages || false),
    oldestLoadedMessageId: Number(conversation.oldestLoadedMessageId || 0),
    messages: Array.isArray(conversation.messages)
        ? conversation.messages.map((message) => normalizeMessage(message))
        : [],
});
