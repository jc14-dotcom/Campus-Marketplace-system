const fs = require('fs');
let cw = fs.readFileSync('resources/js/Components/Chat/ChatWindow.vue', 'utf8');

cw = cw.replace(/class="space-y-4 p-4/g, 'class="flex flex-col p-4');
cw = cw.replace(/v-for="message in activeMessages"/g, 'v-for="(message, index) in activeMessages"');
cw = cw.replace(/:message="message"/g, ':message="message"\n                                                :is-group-start="isGroupStart(index)"\n                                                :is-group-end="isGroupEnd(index)"\n                                                :show-time-divider="showTimeDivider(index)"\n                                                :is-latest="index === activeMessages.length - 1"');

const methods = \

const TIME_GAP_THRESHOLD = 10 * 60 * 1000;
const DIVIDER_THRESHOLD = 60 * 60 * 1000;

const isGroupStart = (index) => {
    if (index === 0) return true;
    const currentMsg = activeMessages.value[index];
    const prevMsg = activeMessages.value[index - 1];
    if (currentMsg.senderId !== prevMsg.senderId) return true;
    const currentTime = new Date(currentMsg.createdAt).getTime();
    const prevTime = new Date(prevMsg.createdAt).getTime();
    if (currentTime - prevTime > TIME_GAP_THRESHOLD) return true;
    return false;
};

const isGroupEnd = (index) => {
    if (index === activeMessages.value.length - 1) return true;
    const currentMsg = activeMessages.value[index];
    const nextMsg = activeMessages.value[index + 1];
    if (currentMsg.senderId !== nextMsg.senderId) return true;
    const currentTime = new Date(currentMsg.createdAt).getTime();
    const nextTime = new Date(nextMsg.createdAt).getTime();
    if (nextTime - currentTime > TIME_GAP_THRESHOLD) return true;
    return false;
};

const showTimeDivider = (index) => {
    if (index === 0) return true;
    const currentMsg = activeMessages.value[index];
    const prevMsg = activeMessages.value[index - 1];
    const currentTime = new Date(currentMsg.createdAt).getTime();
    const prevTime = new Date(prevMsg.createdAt).getTime();
    return currentTime - prevTime > DIVIDER_THRESHOLD;
};

\;
cw = cw.replace('const showJumpToLatestButton = computed', methods + 'const showJumpToLatestButton = computed');

fs.writeFileSync('resources/js/Components/Chat/ChatWindow.vue', cw, 'utf8');
