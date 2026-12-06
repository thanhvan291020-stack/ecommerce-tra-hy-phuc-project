document.addEventListener(
    'DOMContentLoaded',
    function () {

        const toggle = document.getElementById(
            'hyphuc-ai-toggle'
        );

        const chatbox = document.getElementById(
            'hyphuc-ai-chatbox'
        );

        const closeButton =
            document.getElementById(
                'hyphuc-ai-close'
        );

        const sendButton = document.getElementById(
            'hyphuc-ai-send'
        );

        const question = document.getElementById(
            'hyphuc-ai-question'
        );

        const messages = document.getElementById(
            'hyphuc-ai-messages'
        );

        if (
            !toggle ||
            !chatbox ||
            !closeButton ||
            !sendButton ||
            !question ||
            !messages
        ) {
            console.error(
                'Hỷ Phúc A.I: Không tìm thấy thành phần chatbot.'
            );

            return;
        }

        /*
         * Mở chatbot.
         */
        function openChat()
        {
            chatbox.classList.remove(
                'hyphuc-ai-hidden'
            );

            window.setTimeout(
                function () {
                    question.focus();
                },
                250
            );
        }

        /*
         * Đóng chatbot.
         */
        function closeChat()
        {
            chatbox.classList.add(
                'hyphuc-ai-hidden'
            );
        }

        /*
         * Nút AI:
         * Bấm lần 1 mở.
         * Bấm lần 2 đóng.
         */
        toggle.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();

                if (
                    chatbox.classList.contains(
                        'hyphuc-ai-hidden'
                    )
                ) {

                    openChat();

                } else {

                    closeChat();

                }

            }
        );

        /*
         * Nút X:
         * Luôn đóng chatbot.
         */
        closeButton.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();

                closeChat();

            }
        );

        /*
         * Thêm tin nhắn.
         */
        function addMessage(
            type,
            text
        ) {

            const message =
                document.createElement(
                    'div'
                );

            message.className =
                'hyphuc-ai-message ' +
                type;

            message.textContent =
                text;

            messages.appendChild(
                message
            );

            messages.scrollTop =
                messages.scrollHeight;

            return message;
        }

        /*
         * Gửi câu hỏi đến WordPress.
         */
        function sendQuestion()
        {
            const userQuestion =
                question.value.trim();

            if (
                userQuestion === ''
            ) {
                return;
            }

            /*
             * Hiển thị câu hỏi khách.
             */
            addMessage(
                'user',
                userQuestion
            );

            question.value = '';

            /*
             * Khóa nút trong lúc AI xử lý.
             */
            sendButton.disabled = true;

            question.disabled = true;

            /*
             * Hiển thị trạng thái đang trả lời.
             */
            const aiMessage =
                addMessage(
                    'ai',
                    'Hỷ Phúc A.I đang suy nghĩ...'
                );

            /*
             * Kiểm tra dữ liệu AJAX.
             */
            if (
                typeof hyphucAI ===
                'undefined'
            ) {

                aiMessage.textContent =
                    'Không tìm thấy cấu hình kết nối Hỷ Phúc A.I.';

                sendButton.disabled =
                    false;

                question.disabled =
                    false;

                return;
            }

           /*
 * Tạo dữ liệu gửi đến WordPress.
 */
const formData =
    new FormData();

formData.append(
    'action',
    'hyphuc_ai_chat'
);

formData.append(
    'question',
    userQuestion
);

formData.append(
    'nonce',
    hyphucAI.nonce
);

/*
 * Gọi AJAX WordPress.
 */
fetch(
    hyphucAI.ajaxUrl,
    {
        method:
            'POST',

        body:
            formData,

        credentials:
            'same-origin'
    }
)
.then(
    async function (response) {

        const rawText =
            await response.text();


        /*
         * HTTP lỗi.
         */
        if (!response.ok) {

            console.error(
                'Hỷ Phúc A.I HTTP Error:',
                {
                    status: response.status,
                    response: rawText
                }
            );


            throw new Error(
                'HTTP ' +
                response.status
            );
        }


        /*
         * Response thành công nhưng
         * phải là JSON hợp lệ.
         */
        try {

            return JSON.parse(
                rawText
            );

        } catch (jsonError) {

            console.error(
                'Hỷ Phúc A.I Invalid JSON:',
                rawText
            );


            throw new Error(
                'Server trả dữ liệu không hợp lệ.'
            );
        }

    }
)
.then(
    function (data) {

        if (
            data.success &&
            data.data &&
            data.data.message
        ) {

            /*
             * Dùng innerHTML để
             * hiển thị xuống dòng
             * từ nl2br() trong PHP.
             */
            let aiAnswer =
                data.data.message;

            /*
            * Chuyển Markdown cơ bản
            * thành nội dung hiển thị đẹp.
            */

            /* **Chữ đậm** */
            aiAnswer =
                aiAnswer.replace(
                    /\*\*(.*?)\*\*/g,
                    '<strong>$1</strong>'
                );

            /* * Chữ nghiêng */
            aiAnswer =
                aiAnswer.replace(
                    /\*(.*?)\*/g,
                    '<em>$1</em>'
                );

            /* Gạch đầu dòng */
            aiAnswer =
                aiAnswer.replace(
                    /^[\-\*]\s+/gm,
                    '• '
                );

            /* Xuống dòng */
            aiAnswer =
                aiAnswer.replace(
                    /\n/g,
                    '<br>'
                );

            aiMessage.innerHTML =
                aiAnswer;

        } else {

            let errorMessage =
                'Hỷ Phúc A.I chưa thể trả lời.';

            if (
                data.data &&
                data.data.message
            ) {

                errorMessage =
                    data.data.message;

            }

            aiMessage.textContent =
                errorMessage;

            console.error(
                'Hỷ Phúc A.I AJAX:',
                data
            );

        }

    }
)
        .catch(
            function (error) {

                /*
                * Ghi lỗi kỹ thuật ra Console
                * để phục vụ debug.
                */
                console.error(
                    'Hỷ Phúc A.I Fetch Error:',
                    error
                );


                /*
                * Người dùng chỉ cần thấy
                * thông báo thân thiện.
                */
                aiMessage.textContent =
                    'Dạ, hệ thống đang gặp lỗi kết nối. ' +
                    'Anh/Chị thử lại giúp em sau ít phút nhé.';

            }
        )
        .finally(
            function () {

                sendButton.disabled =
                    false;

                question.disabled =
                    false;

                question.focus();

                messages.scrollTop =
                    messages.scrollHeight;

            }
        );
        }

        /*
         * Bấm nút Gửi.
         */
        sendButton.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                sendQuestion();

            }
        );

        /*
         * Bấm Enter để gửi.
         */
        question.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key ===
                    'Enter'
                ) {

                    event.preventDefault();

                    sendQuestion();

                }

            }
        );

    }
);