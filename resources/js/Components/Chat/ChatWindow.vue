<template>
	<section class="grid gap-4" :class="layoutClass">
		<ConversationList
			v-if="showConversationPane"
			v-model="selectedConversationId"
			:conversations="conversations"
			:typing-by-conversation="typingByConversation"
			:online-by-conversation="onlineByConversation"
			@select="handleSelect"
		/>

		<div v-if="showChatPane" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/85 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-900/80">
			<div class="border-b border-slate-700/80 bg-slate-900 px-4 py-3">
				<div class="flex items-center justify-between gap-3">
					<div class="flex items-center gap-3">
						<button
							v-if="isCompactViewport"
							type="button"
							class="rounded-full p-2 text-blue-400 transition hover:bg-slate-800 hover:text-blue-300"
							@click="goBackToConversationList"
						>
							<span class="sr-only">Back to conversations</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
						<img class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-600/70" :src="activeConversationAvatar" :alt="activeConversationTitle">
						<div>
							<h2 class="text-xl leading-tight font-bold text-white">{{ activeConversationTitle }}</h2>
							<p class="mt-0.5 text-xs font-medium" :class="activeConversationOnline ? 'text-emerald-400' : 'text-slate-400'">
								{{ activeConversationOnline ? 'Online' : 'Offline' }}
							</p>
						</div>
					</div>

					<div class="flex items-center gap-1.5">
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="emitHeaderAction('call')">
							<span class="sr-only">Call</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.5 4.5h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 3.5 6.7 2 2 0 0 1 5.5 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="emitHeaderAction('video')">
							<span class="sr-only">Video</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="6" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="m15 10 6-3v10l-6-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
						<button type="button" class="rounded-full p-2 text-blue-500 transition hover:bg-slate-800 hover:text-blue-400" @click="handleInfoClick">
							<span class="sr-only">Conversation info</span>
							<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 10v6m0-8h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
						</button>
					</div>
				</div>
			</div>

			<div v-if="loading" class="p-4 text-sm text-slate-500 dark:text-slate-400">Loading conversations...</div>
			<div v-else-if="errorMessage" class="m-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ errorMessage }}</div>
			<div v-else-if="!activeConversation" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
				Select a conversation to view messages.
			</div>
			<div v-else-if="!activeMessages.length" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ emptyMessage }}</div>

			<div class="relative">
				<div ref="messagesContainer" class="flex flex-col p-4 h-[56vh] overflow-auto bg-slate-50/60 dark:bg-slate-950/40 md:h-[62vh]" @scroll="handleScroll">
					<p v-if="isLoadingOlder" class="text-center text-xs text-slate-500 dark:text-slate-400">Loading older messages...</p>

					<div
						v-for="(message, index) in activeMessages"
						:id="`chat-message-${message.id}`"
						:key="message.id"
					>
						<ChatBubble
							:message="message"
							:current-user-id="currentUserId"
							:is-group-start="isGroupStart(index)"
							:is-group-end="isGroupEnd(index)"
							:show-time-divider="showTimeDivider(index)"
							:is-latest="index === (activeMessages.length - 1)"
							:is-reply-target-highlighted="Number(highlightedReplyTargetId || 0) === Number(message.id)"
							@action="handleMessageAction"
							@retry="handleRetryMessage"
							@media-load="handleBubbleMediaLoad"
						/>
					</div>
					<p v-if="typingLabel" class="text-xs text-slate-500 dark:text-slate-400">{{ typingLabel }}</p>
				</div>

				<Transition
					enter-active-class="transition duration-200 ease-out"
					enter-from-class="opacity-0 translate-y-2"
					enter-to-class="opacity-100 translate-y-0"
					leave-active-class="transition duration-150 ease-in"
					leave-from-class="opacity-100 translate-y-0"
					leave-to-class="opacity-0 translate-y-2"
				>
					<button
						v-if="showJumpToLatestButton"
						type="button"
						class="absolute bottom-4 left-1/2 inline-flex h-10 w-10 -translate-x-1/2 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-700 shadow-md transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
						:class="{
							'jump-scroll-wiggle': scrollAnimationActive,
							'jump-click-pop': jumpClickAnimationActive,
						}"
						@click="scrollToLatest"
					>
						<span class="sr-only">Scroll to latest message</span>
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</button>
				</Transition>
			</div>

			<MessageInput
				ref="messageInputRef"
				v-model="draft"
				:disabled="loading || !activeConversation || isConversationBlocked"
				:placeholder="composerPlaceholder"
				:reply-preview="replyPreview"
				@send="handleSend"
				@clear-reply="clearReplyPreview"
				@typing-start="handleTypingStart"
				@typing-stop="handleTypingStop"
			/>
		</div>

		<aside v-if="showInfoPane && activeConversation" class="relative overflow-hidden rounded-2xl border border-slate-700 bg-slate-900 p-4 text-slate-100 shadow-xl">
			<button
				v-if="isCompactViewport"
				type="button"
				class="absolute left-3 top-3 rounded-md p-1.5 text-slate-300 transition hover:bg-slate-800 hover:text-slate-100"
				@click="goBackToChatFromInfo"
			>
				<span class="sr-only">Back to chat</span>
				<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
			<button type="button" class="absolute right-3 top-3 rounded-md p-1.5 text-slate-400 transition hover:bg-slate-800 hover:text-slate-200" @click="toggleInfoPanel">
				<span class="sr-only">Close contact panel</span>
				<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
			</button>

			<div class="pt-1 text-center">
				<img class="mx-auto h-20 w-20 rounded-full object-cover ring-2 ring-slate-600" :src="activeConversationAvatar" :alt="activeConversationTitle">
				<p class="mt-4 text-3xl font-bold text-white">{{ activeConversationTitle }}</p>
				<p class="mt-1 text-lg text-slate-300">{{ activeConversation?.partnerEmail || 'Marketplace user' }}</p>
			</div>

			<div class="mt-5 grid grid-cols-2 gap-3">
				<button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-600 bg-slate-800/30 px-3 py-2.5 text-sm font-semibold text-slate-100 transition hover:bg-slate-800" @click="emitHeaderAction('call')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.5 4.5h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 3.5 6.7 2 2 0 0 1 5.5 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Audio call
				</button>
				<button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-600 bg-slate-800/30 px-3 py-2.5 text-sm font-semibold text-slate-100 transition hover:bg-slate-800" @click="emitHeaderAction('video')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="6" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="m15 10 6-3v10l-6-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Video call
				</button>
			</div>

			<div class="mt-6">
				<button
					type="button"
					class="flex w-full items-center justify-between rounded-lg px-1 py-1 text-left transition hover:bg-slate-800/40"
					@click="mediaSectionExpanded = !mediaSectionExpanded"
				>
					<p class="text-lg font-semibold text-slate-100">Media</p>
					<svg class="h-4 w-4 text-slate-300 transition" :class="mediaSectionExpanded ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</button>
				<div v-if="mediaSectionExpanded">
					<div v-if="mediaAttachments.length" class="mt-3 grid grid-cols-3 gap-2">
						<a v-for="(attachment, index) in mediaPreview" :key="attachment.id" :href="attachment.url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl" :class="index === 2 && remainingMediaCount > 0 ? 'relative' : ''">
							<img :src="attachment.url" :alt="attachment.name" class="h-20 w-full object-cover">
							<div v-if="index === 2 && remainingMediaCount > 0" class="absolute inset-0 flex items-center justify-center bg-slate-950/65 text-lg font-semibold text-white">+{{ remainingMediaCount }}</div>
						</a>
					</div>
					<p v-else class="mt-2 text-sm text-slate-400">No shared media yet.</p>
				</div>
			</div>

			<div class="mt-6">
				<button
					type="button"
					class="flex w-full items-center justify-between rounded-lg px-1 py-1 text-left transition hover:bg-slate-800/40"
					@click="filesSectionExpanded = !filesSectionExpanded"
				>
					<p class="text-lg font-semibold text-slate-100">Files</p>
					<svg class="h-4 w-4 text-slate-300 transition" :class="filesSectionExpanded ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</button>
				<div v-if="filesSectionExpanded">
					<div v-if="fileAttachments.length" class="mt-3 space-y-2">
						<a
							v-for="file in fileAttachments"
							:key="file.id"
							:href="file.url"
							:download="file.name || 'attachment'"
							class="flex items-center justify-between rounded-xl bg-slate-700/70 px-3 py-2.5 transition hover:bg-slate-700"
						>
							<div class="min-w-0">
								<p class="truncate text-sm font-semibold text-slate-100">{{ file.name }}</p>
								<p class="mt-0.5 text-xs text-slate-300">{{ formatFileMeta(file) }}</p>
							</div>
							<svg class="h-4 w-4 shrink-0 text-slate-200" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 16v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</a>
					</div>
					<p v-else class="mt-2 text-sm text-slate-400">No shared files yet.</p>
				</div>
			</div>

			<div class="mt-6 border-t border-slate-700 pt-4">
				<div class="flex items-center justify-between gap-3">
					<div>
						<p class="text-base font-semibold text-white">Mute notifications</p>
						<p class="text-xs text-slate-400">{{ muteStatusLabel }}</p>
					</div>
					<select
						v-model="selectedMuteOption"
						class="rounded-md border border-slate-600 bg-slate-800 px-2 py-1.5 text-xs text-slate-100"
					>
						<option v-for="option in muteOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
					</select>
				</div>

				<div class="mt-3 flex items-center gap-2">
					<button
						type="button"
						class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
						@click="applyMuteSelection"
					>
						Apply
					</button>

					<button
						type="button"
						class="inline-flex items-center rounded-lg border border-slate-600 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-slate-800"
						@click="clearMuteNotifications"
					>
						Unmute
					</button>
				</div>
			</div>

			<div class="mt-5 space-y-2 border-t border-slate-700 pt-4">
				<div
					v-if="activeConversation?.rating?.canRateSeller"
					class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-3 py-3"
				>
					<p class="text-sm font-semibold text-amber-200">You can now rate this seller.</p>
					<button
						type="button"
						class="mt-2 inline-flex items-center rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-slate-900 transition hover:bg-amber-400"
						@click="emitPanelAction('rate-seller')"
					>
						Rate seller
					</button>
				</div>

				<div
					v-else-if="activeConversation?.rating?.alreadyRated"
					class="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-3 py-3"
				>
					<p class="text-sm font-semibold text-emerald-200">
						You already rated this seller {{ '★'.repeat(Number(activeConversation?.rating?.userRating?.rating || 0)) }}
					</p>
				</div>

				<button
					v-if="activeConversation?.blockedByMe"
					type="button"
					class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-emerald-300 transition hover:bg-emerald-950/40"
					@click="emitPanelAction('unblock-user')"
				>
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m9 12 2 2 4-4m6-1a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Unblock user
				</button>
				<button
					v-else
					type="button"
					class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40"
					@click="emitPanelAction('block-user')"
				>
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="m8.5 8.5 7 7m0-7-7 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
					Block user
				</button>
				<button type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40" @click="emitPanelAction('report-user')">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 9v4m0 3h.01M10.3 4.5 3.8 16a1.2 1.2 0 0 0 1.04 1.8h14.32A1.2 1.2 0 0 0 20.2 16L13.7 4.5a1 1 0 0 0-1.74 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
					Report user
				</button>
				<button type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-rose-400 transition hover:bg-rose-950/40" @click="handleDeleteConversation(selectedConversationId)">
					<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 3h6m-9 4h12m-1 0-.7 11.1A2 2 0 0 1 14.3 20H9.7a2 2 0 0 1-1.99-1.9L7 7m3 4v5m4-5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					Delete chat
				</button>
			</div>
		</aside>

		<Teleport to="body">
			<Transition
				enter-active-class="transition ease-out duration-200"
				enter-from-class="opacity-0"
				enter-to-class="opacity-100"
				leave-active-class="transition ease-in duration-150"
				leave-from-class="opacity-100"
				leave-to-class="opacity-0"
			>
				<div v-if="reactionDetailsOpen" class="fixed inset-0 z-[220] flex items-center justify-center p-4">
					<div class="absolute inset-0 bg-black/70" @click="closeReactionDetails" />

					<div class="relative z-10 w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-700 bg-slate-900 text-slate-100 shadow-2xl">
						<div class="flex items-center justify-between border-b border-slate-700/80 px-5 py-4">
							<h3 class="text-lg font-semibold">Message reactions</h3>
							<button
								type="button"
								class="rounded-full bg-slate-700/80 p-2 text-slate-200 transition hover:bg-slate-600"
								@click="closeReactionDetails"
							>
								<span class="sr-only">Close reaction details</span>
								<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M6 18 18 6M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
								</svg>
							</button>
						</div>

						<div class="px-5 pt-4">
							<div class="flex flex-wrap rounded-full border border-slate-700/80 bg-slate-900/50 p-1">
								<button
									type="button"
									class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
									:class="reactionDetailsFilter === 'all' ? 'bg-slate-600 text-white' : 'text-slate-300 hover:bg-slate-800'"
									@click="reactionDetailsFilter = 'all'"
								>
									All {{ reactionDetailsEntries.length }}
								</button>

								<button
									v-for="group in reactionDetailsGroups"
									:key="group.emoji"
									type="button"
									class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
									:class="reactionDetailsFilter === group.emoji ? 'bg-slate-600 text-white' : 'text-slate-300 hover:bg-slate-800'"
									@click="reactionDetailsFilter = group.emoji"
								>
									{{ group.emoji }} {{ group.count }}
								</button>
							</div>
						</div>

						<div class="max-h-[50vh] overflow-y-auto px-5 py-4">
							<div
								v-for="entry in filteredReactionDetailsEntries"
								:key="entry.id"
								class="flex items-center justify-between rounded-xl px-2 py-2"
								:class="entry.isMine ? 'cursor-pointer hover:bg-slate-800/80' : ''"
								@click="removeOwnReactionFromModal(entry)"
							>
								<div class="flex items-center gap-3">
									<img class="h-10 w-10 rounded-full object-cover" :src="entry.avatar" :alt="entry.userName">
									<div>
										<p class="text-sm font-semibold text-slate-100">{{ entry.userName }}</p>
										<p class="text-xs text-slate-400">{{ entry.isMine ? 'Click to remove' : 'Reacted to this message' }}</p>
									</div>
								</div>

								<span class="text-2xl leading-none">{{ entry.emoji }}</span>
							</div>

							<p v-if="!filteredReactionDetailsEntries.length" class="py-8 text-center text-sm text-slate-400">
								No reactions found for this filter.
							</p>
						</div>
					</div>
				</div>
			</Transition>
		</Teleport>

		<Teleport to="body">
			<Transition
				enter-active-class="transition ease-out duration-200"
				enter-from-class="opacity-0"
				enter-to-class="opacity-100"
				leave-active-class="transition ease-in duration-150"
				leave-from-class="opacity-100"
				leave-to-class="opacity-0"
			>
				<div
					v-if="imageViewerOpen"
					class="fixed inset-0 z-[230] bg-black/95"
					@touchstart.passive="handleImageViewerTouchStart"
					@touchend.passive="handleImageViewerTouchEnd"
				>
					<div class="absolute inset-0 flex items-center justify-center px-4 py-16">
						<img
							v-if="currentViewedImage"
							:src="currentViewedImage.url"
							:alt="currentViewedImage.name || 'Image preview'"
							class="max-h-full max-w-full select-none object-contain transition-transform duration-150"
							:style="imageViewerImageStyle"
							draggable="false"
						>
					</div>

					<div class="pointer-events-none absolute inset-x-0 top-0 flex items-center justify-between p-4">
						<div class="pointer-events-auto rounded-full bg-black/60 px-3 py-1.5 text-xs font-medium text-white/90">
							{{ imageViewerItems.length ? (imageViewerIndex + 1) : 0 }} / {{ imageViewerItems.length }}
						</div>

						<div class="pointer-events-auto flex items-center gap-2">
							<button
								type="button"
								class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80 disabled:cursor-not-allowed disabled:opacity-40"
								:disabled="!canZoomOutImage"
								@click="zoomOutImage"
							>
								<span class="sr-only">Zoom out</span>
								<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 12h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
							</button>

							<button
								type="button"
								class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80 disabled:cursor-not-allowed disabled:opacity-40"
								:disabled="!canZoomInImage"
								@click="zoomInImage"
							>
								<span class="sr-only">Zoom in</span>
								<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
							</button>

							<a
								v-if="currentViewedImage"
								:href="currentViewedImage.url"
								:download="currentViewedImage.name || 'image'"
								class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80"
								target="_blank"
								rel="noopener noreferrer"
							>
								<span class="sr-only">Download image</span>
								<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 16v2a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
							</a>

							<button
								type="button"
								class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80"
								@click="closeImageViewer"
							>
								<span class="sr-only">Close image viewer</span>
								<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
							</button>
						</div>
					</div>

					<button
						type="button"
						class="absolute left-4 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80 disabled:cursor-not-allowed disabled:opacity-40"
						:disabled="!hasPrevImage"
						@click="showPrevImage"
					>
						<span class="sr-only">Previous image</span>
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</button>

					<button
						type="button"
						class="absolute right-4 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-black/80 disabled:cursor-not-allowed disabled:opacity-40"
						:disabled="!hasNextImage"
						@click="showNextImage"
					>
						<span class="sr-only">Next image</span>
						<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</button>

					<button
						type="button"
						class="absolute inset-0 -z-10"
						@click="closeImageViewer"
					>
						<span class="sr-only">Close image viewer backdrop</span>
					</button>
				</div>
			</Transition>
		</Teleport>
	</section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ChatBubble from '@/Components/Chat/ChatBubble.vue';
import ConversationList from '@/Components/Chat/ConversationList.vue';
import MessageInput from '@/Components/Chat/MessageInput.vue';

const props = defineProps({
	conversations: {
		type: Array,
		default: () => [],
	},
	currentUserName: {
		type: String,
		default: 'You',
	},
	currentUserAvatar: {
		type: String,
		default: '/images/avatar-default.svg',
	},
	currentUserId: {
		type: [Number, String],
		required: true,
	},
	initialConversationId: {
		type: [Number, String, null],
		default: null,
	},
	loading: {
		type: Boolean,
		default: false,
	},
	emptyMessage: {
		type: String,
		default: 'No messages yet.',
	},
	errorMessage: {
		type: String,
		default: '',
	},
	typingByConversation: {
		type: Object,
		default: () => ({}),
	},
	onlineByConversation: {
		type: Object,
		default: () => ({}),
	},
	loadingOlderByConversation: {
		type: Object,
		default: () => ({}),
	},
	composerAction: {
		type: Object,
		default: null,
	},
});

const emit = defineEmits(['send', 'select-conversation', 'delete-conversation', 'typing-start', 'typing-stop', 'retry-message', 'message-action', 'header-action', 'panel-action', 'load-older-messages']);

const selectedConversationId = ref(props.initialConversationId ?? props.conversations[0]?.id ?? null);
const draft = ref('');
const replyPreview = ref(null);
const showInfoPanel = ref(false);
const mediaSectionExpanded = ref(false);
const filesSectionExpanded = ref(false);
const selectedMuteOption = ref('off');
const muteUntilByConversation = ref({});
const messagesContainer = ref(null);
const messageInputRef = ref(null);
const shouldAutoScroll = ref(true);
const scrollAnimationActive = ref(false);
const jumpClickAnimationActive = ref(false);
const reactionDetailsOpen = ref(false);
const reactionDetailsMessage = ref(null);
const reactionDetailsFilter = ref('all');
const highlightedReplyTargetId = ref(null);
const imageViewerOpen = ref(false);
const imageViewerIndex = ref(0);
const imageViewerZoom = ref(1);
const imageViewerTouchStartX = ref(null);
const imageViewerTouchStartY = ref(null);
const isCompactViewport = ref(false);
const compactView = ref('list');
const lastAutoLoadAt = ref(0);
const AUTO_LOAD_TOP_THRESHOLD = 56;
const AUTO_LOAD_COOLDOWN_MS = 700;
const IMAGE_VIEWER_MIN_ZOOM = 1;
const IMAGE_VIEWER_MAX_ZOOM = 3;
const IMAGE_VIEWER_ZOOM_STEP = 0.25;
const IMAGE_VIEWER_SWIPE_THRESHOLD = 56;
const muteOptions = [
	{ value: 'off', label: 'Off' },
	{ value: '15m', label: '15 minutes' },
	{ value: '1h', label: '1 hour' },
	{ value: '8h', label: '8 hours' },
	{ value: '1d', label: '1 day' },
	{ value: '7d', label: '7 days' },
	{ value: 'until-change', label: 'Until I turn it back on' },
];
let scrollAnimationTimer = null;
let jumpClickAnimationTimer = null;
let replyTargetHighlightTimer = null;

const updateViewportState = () => {
	const wasCompact = isCompactViewport.value;
	isCompactViewport.value = typeof window !== 'undefined' && window.innerWidth < 768;

	if (!isCompactViewport.value) {
		compactView.value = 'chat';
		return;
	}

	if (!wasCompact) {
		if (showInfoPanel.value && activeConversation.value) {
			compactView.value = 'info';
			return;
		}

		compactView.value = selectedConversationId.value ? 'chat' : 'list';
	}
};

watch(() => props.initialConversationId, (nextValue) => {
	if (nextValue != null) {
		selectedConversationId.value = nextValue;
		emit('select-conversation', nextValue);
	}
});

watch(() => props.conversations, (nextConversations) => {
	if (!nextConversations.length) {
		selectedConversationId.value = null;
		return;
	}

	const hasSelected = nextConversations.some((item) => item.id === selectedConversationId.value);
	if (!hasSelected) {
		selectedConversationId.value = nextConversations[0].id;
		emit('select-conversation', nextConversations[0].id);
	}
}, { deep: true });

const activeConversation = computed(() => {
	return props.conversations.find((item) => item.id === selectedConversationId.value) || null;
});

const layoutClass = computed(() => {
	if (isCompactViewport.value) {
		return 'grid-cols-1';
	}

	if (showInfoPanel.value) {
		return 'md:grid-cols-[320px_minmax(0,1fr)] xl:grid-cols-[320px_minmax(0,1fr)_280px]';
	}

	return 'md:grid-cols-[320px_minmax(0,1fr)]';
});

const showConversationPane = computed(() => {
	if (!isCompactViewport.value) {
		return true;
	}

	return compactView.value === 'list';
});

const showChatPane = computed(() => {
	if (!isCompactViewport.value) {
		return true;
	}

	return compactView.value === 'chat';
});

const showInfoPane = computed(() => {
	if (!showInfoPanel.value) {
		return false;
	}

	if (!isCompactViewport.value) {
		return true;
	}

	return compactView.value === 'info';
});

const activeConversationTitle = computed(() => activeConversation.value?.title || 'Conversation');
const activeConversationAvatar = computed(() => activeConversation.value?.avatar || '/images/avatar-default.svg');
const activeConversationSubtitle = computed(() => {
	if (!activeConversation.value) {
		return 'Your secure marketplace chat';
	}

	if (typingLabel.value) {
		return typingLabel.value;
	}

	if (activeConversationOnline.value) {
		return 'Online now';
	}

	return activeConversation.value.unreadCount > 0
		? `${activeConversation.value.unreadCount} unread`
		: 'All messages read';
});
const isConversationBlocked = computed(() => Boolean(activeConversation.value?.blockedByMe || activeConversation.value?.blockedByOther));
const composerPlaceholder = computed(() => {
	if (activeConversation.value?.blockedByMe) {
		return 'You blocked this user.';
	}

	if (activeConversation.value?.blockedByOther) {
		return 'You cannot reply to this conversation.';
	}

	return 'Type a message...';
});
const activeMessages = computed(() => activeConversation.value?.messages || []);
const MESSAGE_GROUP_GAP_MS = 10 * 60 * 1000;
const TIME_DIVIDER_GAP_MS = 60 * 60 * 1000;

const messageAt = (index) => activeMessages.value[index] || null;

const isGroupStart = (index) => {
	const current = messageAt(index);
	const prev = messageAt(index - 1);

	if (!current || !prev) {
		return true;
	}

	if (String(current.senderId) !== String(prev.senderId)) {
		return true;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const prevTime = new Date(prev.createdAt || 0).getTime();
    return (currentTime - prevTime) > MESSAGE_GROUP_GAP_MS;
};

const isGroupEnd = (index) => {
	const current = messageAt(index);
	const next = messageAt(index + 1);

	if (!current || !next) {
		return true;
	}

	if (String(current.senderId) !== String(next.senderId)) {
		return true;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const nextTime = new Date(next.createdAt || 0).getTime();
	return (nextTime - currentTime) > MESSAGE_GROUP_GAP_MS;
};

const showTimeDivider = (index) => {
	if (index <= 0) {
		return false;
	}

	const current = messageAt(index);
	const prev = messageAt(index - 1);
	if (!current || !prev) {
		return false;
	}

	const currentTime = new Date(current.createdAt || 0).getTime();
	const prevTime = new Date(prev.createdAt || 0).getTime();
	return (currentTime - prevTime) > TIME_DIVIDER_GAP_MS;
};

const conversationAttachments = computed(() => {
	return activeMessages.value.flatMap((message) => Array.isArray(message.attachments) ? message.attachments : []);
});
const mediaAttachments = computed(() => conversationAttachments.value.filter((attachment) => attachment.isImage));
const mediaPreview = computed(() => mediaAttachments.value.slice(0, 3));
const remainingMediaCount = computed(() => Math.max(0, mediaAttachments.value.length - 3));
const fileAttachments = computed(() => conversationAttachments.value.filter((attachment) => !attachment.isImage).slice(0, 4));
const activeConversationOnline = computed(() => {
	if (!selectedConversationId.value) {
		return false;
	}

	return Boolean(props.onlineByConversation?.[String(selectedConversationId.value)]);
});
const typingLabel = computed(() => {
	if (!selectedConversationId.value) {
		return '';
	}

	return props.typingByConversation?.[String(selectedConversationId.value)] || '';
});
const isLoadingOlder = computed(() => {
	if (!selectedConversationId.value) {
		return false;
	}

	return Boolean(props.loadingOlderByConversation?.[String(selectedConversationId.value)]);
});
const showJumpToLatestButton = computed(() => {
	return Boolean(activeConversation.value && activeMessages.value.length > 0 && !shouldAutoScroll.value);
});

const muteStatusLabel = computed(() => {
	const conversationId = Number(selectedConversationId.value || 0);
	if (!conversationId) {
		return 'Silence alerts for this chat';
	}

	const entry = muteUntilByConversation.value[String(conversationId)] || null;
	if (!entry || entry.option === 'off') {
		return 'Notifications are enabled';
	}

	if (entry.option === 'until-change') {
		return 'Muted until you unmute';
	}

	const expiresAt = Number(entry.expiresAt || 0);
	if (!expiresAt || expiresAt <= Date.now()) {
		return 'Notifications are enabled';
	}

	return `Muted until ${new Date(expiresAt).toLocaleString()}`;
});

const imageViewerItems = computed(() => {
	return activeMessages.value.flatMap((message) => {
		const attachments = Array.isArray(message.attachments) ? message.attachments : [];

		return attachments
			.filter((attachment) => Boolean(attachment?.isImage) && String(attachment?.url || '').trim() !== '')
			.map((attachment) => ({
				key: `${Number(message.id || 0)}:${String(attachment?.id ?? attachment?.url ?? '')}`,
				messageId: Number(message.id || 0),
				attachmentId: Number(attachment?.id || 0),
				url: String(attachment?.url || '').trim(),
				name: String(attachment?.name || 'Image'),
			}));
	});
});

const currentViewedImage = computed(() => imageViewerItems.value[imageViewerIndex.value] || null);
const hasPrevImage = computed(() => imageViewerItems.value.length > 1);
const hasNextImage = computed(() => imageViewerItems.value.length > 1);
const canZoomOutImage = computed(() => imageViewerZoom.value > IMAGE_VIEWER_MIN_ZOOM);
const canZoomInImage = computed(() => imageViewerZoom.value < IMAGE_VIEWER_MAX_ZOOM);
const imageViewerImageStyle = computed(() => ({
	transform: `scale(${imageViewerZoom.value})`,
}));

const reactionDetailsEntries = computed(() => {
	const message = reactionDetailsMessage.value;
	if (!message) {
		return [];
	}

	const sourceList = Array.isArray(message.reactions) && message.reactions.length
		? message.reactions
		: (message.reaction?.emoji || message.reactionEmoji
			? [{
				emoji: String(message.reaction?.emoji || message.reactionEmoji || '').trim(),
				userId: Number(message.reaction?.userId || 0),
			}]
			: []);

	const participants = new Map();
	participants.set(Number(props.currentUserId), {
		name: String(props.currentUserName || 'You'),
		avatar: String(props.currentUserAvatar || '/images/avatar-default.svg'),
	});

	if (activeConversation.value?.partnerId) {
		participants.set(Number(activeConversation.value.partnerId), {
			name: String(activeConversation.value.title || 'User'),
			avatar: String(activeConversation.value.avatar || '/images/avatar-default.svg'),
		});
	}

	for (const item of activeMessages.value) {
		const senderId = Number(item.senderId || 0);
		if (!senderId || participants.has(senderId)) {
			continue;
		}

		participants.set(senderId, {
			name: String(item.senderName || 'User'),
			avatar: String(item.avatar || '/images/avatar-default.svg'),
		});
	}

	return sourceList
		.map((entry, index) => {
			const emoji = String(entry?.emoji || '').trim();
			if (!emoji) {
				return null;
			}

			const userId = Number(entry?.userId || 0);
			const participant = participants.get(userId) || {
				name: userId ? 'User' : 'Unknown user',
				avatar: '/images/avatar-default.svg',
			};
			const explicitName = String(entry?.userName || '').trim();
			const explicitAvatar = String(entry?.userAvatar || '').trim();

			return {
				id: `${emoji}-${userId}-${index}`,
				emoji,
				userId,
				userName: explicitName || participant.name,
				avatar: explicitAvatar || participant.avatar,
				isMine: userId === Number(props.currentUserId),
			};
		})
		.filter(Boolean);
});

const reactionDetailsGroups = computed(() => {
	const summary = new Map();

	for (const entry of reactionDetailsEntries.value) {
		summary.set(entry.emoji, Number(summary.get(entry.emoji) || 0) + 1);
	}

	return Array.from(summary.entries()).map(([emoji, count]) => ({ emoji, count }));
});

const filteredReactionDetailsEntries = computed(() => {
	if (reactionDetailsFilter.value === 'all') {
		return reactionDetailsEntries.value;
	}

	return reactionDetailsEntries.value.filter((entry) => entry.emoji === reactionDetailsFilter.value);
});

const scrollToBottom = async (force = false, smooth = false) => {
	await nextTick();

	if (!messagesContainer.value) {
		return;
	}

	if (!force && !shouldAutoScroll.value) {
		return;
	}

	if (smooth && typeof messagesContainer.value.scrollTo === 'function') {
		messagesContainer.value.scrollTo({
			top: messagesContainer.value.scrollHeight,
			behavior: 'smooth',
		});
		return;
	}

	messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
};

const lockToBottomAfterLayout = () => {
	// Image attachments can change layout after initial render; re-apply bottom lock.
	scrollToBottom(true);

	if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
		window.requestAnimationFrame(() => {
			scrollToBottom(true);
		});
	}

	setTimeout(() => {
		scrollToBottom(true);
	}, 90);

	setTimeout(() => {
		scrollToBottom(true);
	}, 220);
};

watch(() => selectedConversationId.value, () => {
	shouldAutoScroll.value = true;
	lastAutoLoadAt.value = 0;
	replyPreview.value = null;

	const conversationId = Number(selectedConversationId.value || 0);
	const entry = muteUntilByConversation.value[String(conversationId)] || null;
	if (entry?.option && entry.option !== 'off') {
		const expiresAt = Number(entry.expiresAt || 0);
		if (!expiresAt || expiresAt > Date.now()) {
			selectedMuteOption.value = String(entry.option);
		} else {
			delete muteUntilByConversation.value[String(conversationId)];
			muteUntilByConversation.value = { ...muteUntilByConversation.value };
			selectedMuteOption.value = 'off';
		}
	} else {
		selectedMuteOption.value = 'off';
	}

	lockToBottomAfterLayout();
});

watch(() => activeConversation.value?.id, () => {
	shouldAutoScroll.value = true;
	replyPreview.value = null;
	lockToBottomAfterLayout();
});

watch(() => props.composerAction?.token, async () => {
	const token = Number(props.composerAction?.token || 0);
	if (!token) {
		return;
	}

	if (String(props.composerAction?.type || '') === 'prefill') {
		const actionConversationId = Number(props.composerAction?.conversationId || 0);
		if (actionConversationId && actionConversationId !== Number(selectedConversationId.value || 0)) {
			return;
		}

		const incomingText = String(props.composerAction?.text || '').trim();
		if (!incomingText) {
			return;
		}

		if (!String(draft.value || '').trim()) {
			draft.value = incomingText;
		} else if (!String(draft.value || '').includes(incomingText)) {
			draft.value = `${draft.value}\n${incomingText}`;
		}

		await nextTick();
		messageInputRef.value?.focusInput?.();
		return;
	}

	if (String(props.composerAction?.type || '') !== 'reply') {
		return;
	}

	const actionConversationId = Number(props.composerAction?.conversationId || 0);
	if (actionConversationId && actionConversationId !== Number(selectedConversationId.value || 0)) {
		return;
	}

	const sourceMessage = props.composerAction?.message;
	if (!sourceMessage?.id) {
		return;
	}

	replyPreview.value = {
		messageId: Number(sourceMessage.id),
		senderName: String(sourceMessage.senderName || 'User'),
		text: String(sourceMessage.text || '').replace(/\s+/g, ' ').trim(),
		hasAttachments: Boolean(Array.isArray(sourceMessage.attachments) && sourceMessage.attachments.length),
		attachmentPreview: Array.isArray(sourceMessage.attachments) && sourceMessage.attachments.length
			? {
				name: String(sourceMessage.attachments[0]?.name || 'Attachment'),
				url: String(sourceMessage.attachments[0]?.url || '#'),
				isImage: Boolean(sourceMessage.attachments[0]?.isImage || false),
			}
			: null,
	};

	await nextTick();
	messageInputRef.value?.focusInput?.();
});

onMounted(() => {
	updateViewportState();
	window.addEventListener('resize', updateViewportState);
	window.addEventListener('keydown', handleImageViewerKeys);
	shouldAutoScroll.value = true;
	lockToBottomAfterLayout();
});

onBeforeUnmount(() => {
	window.removeEventListener('resize', updateViewportState);
	window.removeEventListener('keydown', handleImageViewerKeys);

	if (scrollAnimationTimer) {
		clearTimeout(scrollAnimationTimer);
		scrollAnimationTimer = null;
	}

	if (jumpClickAnimationTimer) {
		clearTimeout(jumpClickAnimationTimer);
		jumpClickAnimationTimer = null;
	}

	if (replyTargetHighlightTimer) {
		clearTimeout(replyTargetHighlightTimer);
		replyTargetHighlightTimer = null;
	}
});

watch(activeMessages, async () => {
	if (!shouldAutoScroll.value) {
		return;
	}

	lockToBottomAfterLayout();
}, { deep: true });

watch(() => typingLabel.value, (nextValue) => {
	if (!nextValue) {
		return;
	}

	shouldAutoScroll.value = true;
	scrollToBottom(true);
});

watch(imageViewerItems, (items) => {
	if (!items.length) {
		closeImageViewer();
		return;
	}

	if (imageViewerIndex.value > (items.length - 1)) {
		imageViewerIndex.value = items.length - 1;
	}
});

const handleScroll = () => {
	if (!messagesContainer.value) {
		return;
	}

	const top = messagesContainer.value.scrollTop;
	const threshold = 120;
	const remaining = messagesContainer.value.scrollHeight - (top + messagesContainer.value.clientHeight);
	shouldAutoScroll.value = remaining <= threshold;

	if (!shouldAutoScroll.value) {
		scrollAnimationActive.value = true;
		if (scrollAnimationTimer) {
			clearTimeout(scrollAnimationTimer);
		}

		scrollAnimationTimer = setTimeout(() => {
			scrollAnimationActive.value = false;
			scrollAnimationTimer = null;
		}, 220);
	} else {
		scrollAnimationActive.value = false;
	}

	if (!activeConversation.value?.hasMoreMessages || isLoadingOlder.value) {
		return;
	}

	if (top > AUTO_LOAD_TOP_THRESHOLD) {
		return;
	}

	const now = Date.now();
	if ((now - Number(lastAutoLoadAt.value || 0)) < AUTO_LOAD_COOLDOWN_MS) {
		return;
	}

	lastAutoLoadAt.value = now;
	handleLoadOlderMessages();
};

const handleSend = (payload) => {
	if (!selectedConversationId.value) {
		return;
	}

	const outgoingReply = replyPreview.value
		? {
			id: Number(replyPreview.value.messageId),
			senderName: String(replyPreview.value.senderName || 'User'),
			text: String(replyPreview.value.text || ''),
			hasAttachments: Boolean(replyPreview.value.hasAttachments),
			attachmentPreview: replyPreview.value.attachmentPreview
				? {
					name: String(replyPreview.value.attachmentPreview.name || 'Attachment'),
					url: String(replyPreview.value.attachmentPreview.url || '#'),
					isImage: Boolean(replyPreview.value.attachmentPreview.isImage || false),
				}
				: null,
		}
		: null;

	emit('send', {
		conversationId: selectedConversationId.value,
		text: payload.text,
		attachments: payload.attachments || [],
		replyToMessageId: outgoingReply?.id || null,
		replyToMessage: outgoingReply,
	});

	shouldAutoScroll.value = true;
	scrollToBottom(true);
	replyPreview.value = null;
};

const handleSelect = (conversationId) => {
	selectedConversationId.value = conversationId;
	if (isCompactViewport.value) {
		showInfoPanel.value = false;
		compactView.value = 'chat';
	}
	emit('select-conversation', conversationId);
};

const handleDeleteConversation = (conversationId) => {
	emit('delete-conversation', conversationId);
};

const handleRetryMessage = (messageId) => {
	emit('retry-message', {
		conversationId: selectedConversationId.value,
		messageId,
	});
};

const compensateScrollForReactionSpacing = () => {
	if (!messagesContainer.value || shouldAutoScroll.value) {
		return;
	}

	const container = messagesContainer.value;
	const previousScrollHeight = container.scrollHeight;
	const previousScrollTop = container.scrollTop;

	nextTick(() => {
		if (!messagesContainer.value) {
			return;
		}

		const afterPatchHeight = container.scrollHeight;
		const firstDiff = afterPatchHeight - previousScrollHeight;
		if (firstDiff !== 0) {
			container.scrollTop = previousScrollTop + firstDiff;
		}

		if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
			window.requestAnimationFrame(() => {
				if (!messagesContainer.value) {
					return;
				}

				const finalHeight = container.scrollHeight;
				const secondDiff = finalHeight - afterPatchHeight;
				if (secondDiff !== 0) {
					container.scrollTop = container.scrollTop + secondDiff;
				}
			});
		}
	});
};

const handleMessageAction = ({ action, message, emoji, targetMessageId, attachmentId, attachmentUrl }) => {
	if (action === 'jump-reply-target') {
		jumpToReplyTarget(targetMessageId);
		return;
	}

	if (action === 'show-reactions') {
		openReactionDetails(message);
		return;
	}

	if (action === 'open-image-viewer') {
		openImageViewer({ message, attachmentId, attachmentUrl });
		return;
	}

	if (action === 'react') {
		compensateScrollForReactionSpacing();
	}

	emit('message-action', {
		action,
		conversationId: selectedConversationId.value,
		message,
		emoji,
	});
};

const handleBubbleMediaLoad = () => {
	if (!messagesContainer.value) {
		return;
	}

	const remaining = messagesContainer.value.scrollHeight - (messagesContainer.value.scrollTop + messagesContainer.value.clientHeight);

	if (!shouldAutoScroll.value && remaining > 420) {
		return;
	}

	// Keep bottom lock when image attachments load after initial render.
	lockToBottomAfterLayout();
};

const jumpToReplyTarget = (targetMessageId) => {
	const targetId = Number(targetMessageId || 0);
	if (!targetId) {
		return;
	}

	const targetElement = document.getElementById(`chat-message-${targetId}`);
	if (!targetElement) {
		return;
	}

	targetElement.scrollIntoView({
		behavior: 'smooth',
		block: 'center',
		inline: 'nearest',
	});

	highlightedReplyTargetId.value = targetId;
	if (replyTargetHighlightTimer) {
		clearTimeout(replyTargetHighlightTimer);
	}

	replyTargetHighlightTimer = setTimeout(() => {
		highlightedReplyTargetId.value = null;
		replyTargetHighlightTimer = null;
	}, 2200);
};

const handleTypingStart = () => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('typing-start', selectedConversationId.value);
};

const handleTypingStop = () => {
	if (!selectedConversationId.value) {
		return;
	}

	emit('typing-stop', selectedConversationId.value);
};

const toggleInfoPanel = () => {
	showInfoPanel.value = !showInfoPanel.value;

	if (isCompactViewport.value) {
		compactView.value = showInfoPanel.value ? 'info' : 'chat';
	}
};

const handleInfoClick = () => {
	if (!activeConversation.value) {
		return;
	}

	if (isCompactViewport.value) {
		showInfoPanel.value = true;
		compactView.value = 'info';
		return;
	}

	toggleInfoPanel();
};

const goBackToConversationList = () => {
	if (!isCompactViewport.value) {
		return;
	}

	showInfoPanel.value = false;
	compactView.value = 'list';
};

const goBackToChatFromInfo = () => {
	if (!isCompactViewport.value) {
		return;
	}

	compactView.value = 'chat';
};

const emitHeaderAction = (action) => {
	emit('header-action', {
		action,
		conversationId: selectedConversationId.value,
	});
};

const emitPanelAction = (action) => {
	emit('panel-action', {
		action,
		conversationId: selectedConversationId.value,
		conversation: activeConversation.value,
	});
};

const resolveMuteExpiresAt = (option) => {
	const now = Date.now();
	if (option === '15m') {
		return now + (15 * 60 * 1000);
	}

	if (option === '1h') {
		return now + (60 * 60 * 1000);
	}

	if (option === '8h') {
		return now + (8 * 60 * 60 * 1000);
	}

	if (option === '1d') {
		return now + (24 * 60 * 60 * 1000);
	}

	if (option === '7d') {
		return now + (7 * 24 * 60 * 60 * 1000);
	}

	if (option === 'until-change') {
		return null;
	}

	return 0;
};

const applyMuteSelection = () => {
	const conversationId = Number(selectedConversationId.value || 0);
	if (!conversationId) {
		return;
	}

	const option = String(selectedMuteOption.value || 'off');
	if (option === 'off') {
		delete muteUntilByConversation.value[String(conversationId)];
		muteUntilByConversation.value = { ...muteUntilByConversation.value };
		emitPanelAction('unmute-notifications');
		return;
	}

	muteUntilByConversation.value = {
		...muteUntilByConversation.value,
		[String(conversationId)]: {
			option,
			expiresAt: resolveMuteExpiresAt(option),
		},
	};

	emit('panel-action', {
		action: 'mute-notifications',
		conversationId,
		conversation: activeConversation.value,
		option,
		expiresAt: muteUntilByConversation.value[String(conversationId)]?.expiresAt ?? null,
	});
};

const clearMuteNotifications = () => {
	selectedMuteOption.value = 'off';
	applyMuteSelection();
};

const handleLoadOlderMessages = () => {
	if (!selectedConversationId.value) {
		return;
	}

	shouldAutoScroll.value = false;
	emit('load-older-messages', {
		conversationId: selectedConversationId.value,
	});
};

const clearReplyPreview = () => {
	replyPreview.value = null;
};

const openReactionDetails = (message) => {
	const normalized = message || null;
	if (!normalized) {
		return;
	}

	const hasReactions = Boolean(
		(Array.isArray(normalized.reactions) && normalized.reactions.length)
		|| String(normalized.reaction?.emoji || normalized.reactionEmoji || '').trim()
	);

	if (!hasReactions) {
		return;
	}

	reactionDetailsMessage.value = normalized;
	reactionDetailsFilter.value = 'all';
	reactionDetailsOpen.value = true;
};

const closeReactionDetails = () => {
	reactionDetailsOpen.value = false;
	reactionDetailsMessage.value = null;
	reactionDetailsFilter.value = 'all';
};

const openImageViewer = ({ message, attachmentId, attachmentUrl }) => {
	const list = imageViewerItems.value;
	if (!list.length) {
		return;
	}

	const targetMessageId = Number(message?.id || 0);
	const targetAttachmentId = Number(attachmentId || 0);
	const targetUrl = String(attachmentUrl || '').trim();

	const index = list.findIndex((item) => {
		if (targetAttachmentId > 0 && item.attachmentId > 0) {
			return item.attachmentId === targetAttachmentId;
		}

		if (targetUrl) {
			return item.url === targetUrl;
		}

		return targetMessageId > 0 && item.messageId === targetMessageId;
	});

	imageViewerIndex.value = index >= 0 ? index : 0;
	imageViewerZoom.value = IMAGE_VIEWER_MIN_ZOOM;
	imageViewerOpen.value = true;
};

const closeImageViewer = () => {
	imageViewerOpen.value = false;
	imageViewerZoom.value = IMAGE_VIEWER_MIN_ZOOM;
	imageViewerTouchStartX.value = null;
	imageViewerTouchStartY.value = null;
};

const showPrevImage = () => {
	const total = imageViewerItems.value.length;
	if (total < 2) {
		return;
	}

	imageViewerIndex.value = (imageViewerIndex.value - 1 + total) % total;
	imageViewerZoom.value = IMAGE_VIEWER_MIN_ZOOM;
};

const showNextImage = () => {
	const total = imageViewerItems.value.length;
	if (total < 2) {
		return;
	}

	imageViewerIndex.value = (imageViewerIndex.value + 1) % total;
	imageViewerZoom.value = IMAGE_VIEWER_MIN_ZOOM;
};

const zoomOutImage = () => {
	if (!canZoomOutImage.value) {
		return;
	}

	imageViewerZoom.value = Math.max(IMAGE_VIEWER_MIN_ZOOM, imageViewerZoom.value - IMAGE_VIEWER_ZOOM_STEP);
};

const zoomInImage = () => {
	if (!canZoomInImage.value) {
		return;
	}

	imageViewerZoom.value = Math.min(IMAGE_VIEWER_MAX_ZOOM, imageViewerZoom.value + IMAGE_VIEWER_ZOOM_STEP);
};

const handleImageViewerTouchStart = (event) => {
	const touch = event.touches?.[0];
	if (!touch) {
		return;
	}

	imageViewerTouchStartX.value = Number(touch.clientX || 0);
	imageViewerTouchStartY.value = Number(touch.clientY || 0);
};

const handleImageViewerTouchEnd = (event) => {
	const touch = event.changedTouches?.[0];
	if (!touch || imageViewerTouchStartX.value == null || imageViewerTouchStartY.value == null) {
		return;
	}

	const diffX = Number(touch.clientX || 0) - Number(imageViewerTouchStartX.value || 0);
	const diffY = Number(touch.clientY || 0) - Number(imageViewerTouchStartY.value || 0);

	imageViewerTouchStartX.value = null;
	imageViewerTouchStartY.value = null;

	if (Math.abs(diffX) < IMAGE_VIEWER_SWIPE_THRESHOLD || Math.abs(diffX) <= Math.abs(diffY)) {
		return;
	}

	if (diffX < 0) {
		showNextImage();
		return;
	}

	showPrevImage();
};

const handleImageViewerKeys = (event) => {
	if (!imageViewerOpen.value) {
		return;
	}

	if (event.key === 'Escape') {
		event.preventDefault();
		closeImageViewer();
		return;
	}

	if (event.key === 'ArrowLeft') {
		event.preventDefault();
		showPrevImage();
		return;
	}

	if (event.key === 'ArrowRight') {
		event.preventDefault();
		showNextImage();
	}
};

const removeOwnReactionFromModal = (entry) => {
	if (!entry?.isMine || !reactionDetailsMessage.value) {
		return;
	}

	emit('message-action', {
		action: 'react',
		conversationId: selectedConversationId.value,
		message: reactionDetailsMessage.value,
		emoji: entry.emoji,
	});

	closeReactionDetails();
};

const scrollToLatest = () => {
	shouldAutoScroll.value = true;
	jumpClickAnimationActive.value = true;
	if (jumpClickAnimationTimer) {
		clearTimeout(jumpClickAnimationTimer);
	}

	jumpClickAnimationTimer = setTimeout(() => {
		jumpClickAnimationActive.value = false;
		jumpClickAnimationTimer = null;
	}, 260);

	scrollToBottom(true, true);
};

const formatFileMeta = (file) => {
	const ext = String(file.name || '').split('.').pop()?.toUpperCase() || 'FILE';
	return `${Math.max(1, Number(file.sizeKb || 0))} KB · ${ext}`;
};
</script>

<style scoped>
@keyframes jump-scroll-wiggle {
	0% { transform: translateX(-50%) translateY(0); }
	30% { transform: translateX(-50%) translateY(-2px); }
	60% { transform: translateX(-50%) translateY(1px); }
	100% { transform: translateX(-50%) translateY(0); }
}

@keyframes jump-click-pop {
	0% { transform: translateX(-50%) scale(1); }
	45% { transform: translateX(-50%) scale(1.16); }
	100% { transform: translateX(-50%) scale(1); }
}

.jump-scroll-wiggle {
	animation: jump-scroll-wiggle 220ms ease-out;
}

.jump-click-pop {
	animation: jump-click-pop 260ms cubic-bezier(0.2, 0.8, 0.2, 1);
}
</style>
