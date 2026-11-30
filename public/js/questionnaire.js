document.addEventListener('DOMContentLoaded', function () {
    const problemSelect = document.getElementById('problem_id');
    const problemTitle = document.getElementById('titre-probleme');
    const problemStatement = document.getElementById('texte-probleme');
    const selectedProblemDifficulty = document.getElementById('difficulte-probleme-selectionne');
    const problemDifficultyBadge = document.getElementById('badge-difficulte-probleme');
    const statementPrompt = document.getElementById('enonce-probleme');
    const educationLevelSelect = document.getElementById('education_level');
    const educationLevelCard = document.getElementById('conseil-niveau');
    const educationLevelTitle = document.getElementById('titre-conseil-niveau');
    const educationLevelText = document.getElementById('texte-conseil-niveau');
    const recommendedProblemCard = document.getElementById('probleme-recommande');
    const recommendedProblemTitle = document.getElementById('titre-probleme-recommande');
    const chooseRecommendedProblemButton = document.getElementById('choisir-probleme-recommande');
    const choiceFieldIds = [
        'reformulation',
        'data',
        'data_structure',
        'data_type',
        'objective',
        'result_type',
        'example_result',
    ];

    function renderRadioChoices(containerId, fieldName, choices, idPrefix) {
        const container = document.getElementById(containerId);

        if (!container) {
            return;
        }

        container.replaceChildren();

        choices.forEach(function (choice) {
            const column = document.createElement('div');
            column.className = 'col-12';
            const wrapper = document.createElement('div');
            wrapper.className = 'form-check graphe-choix';
            const input = document.createElement('input');
            const label = document.createElement('label');
            const id = idPrefix + '-' + choice.value;

            input.type = 'radio';
            input.id = id;
            input.name = fieldName;
            input.value = choice.value;
            input.required = true;
            input.className = 'form-check-input';
            input.dataset.coherent = String(choice.coherent);
            label.htmlFor = id;
            label.className = 'form-check-label';
            label.textContent = choice.sequence || choice.label;
            wrapper.append(input, label);
            column.appendChild(wrapper);
            container.appendChild(column);
        });
    }

    function updateExampleResultCoherence() {
        const dataField = document.getElementById('data');
        const resultField = document.getElementById('example_result');
        const exampleDataField = document.getElementById('example_data');
        const dataOption = dataField.options[dataField.selectedIndex];
        const expectedResult = dataOption ? dataOption.dataset.expectedResult : '';

        exampleDataField.value = dataField.value;
        Array.from(resultField.options).forEach(function (option) {
            option.dataset.coherent = String(Boolean(expectedResult) && option.value === expectedResult);
        });
    }

    function updateProblemChoices(selectedProblem) {
        const catalog = JSON.parse(selectedProblem.dataset.choiceCatalog);

        choiceFieldIds.forEach(function (fieldId) {
            const field = document.getElementById(fieldId);
            const choices = catalog.fields[fieldId];
            const placeholder = field.options[0];

            field.replaceChildren(placeholder);

            choices.forEach(function (choice) {
                const option = document.createElement('option');
                option.value = choice.value;
                option.textContent = choice.label;
                option.dataset.coherent = String(choice.coherent);
                if (choice.expected_result !== null) {
                    option.dataset.expectedResult = choice.expected_result;
                }
                field.appendChild(option);
            });

            field.value = '';
        });

        renderRadioChoices('choix-demarche', 'operation_choice', catalog.plans, 'demarche');
        renderRadioChoices('choix-ordre-demarche', 'operation_order_choice', catalog.order_choices, 'ordre-demarche');
        updateExampleResultCoherence();
    }

    function updateProblemStatement() {
        if (!problemSelect) {
            return;
        }

        const selectedProblem = problemSelect.options[problemSelect.selectedIndex];

        if (!selectedProblem) {
            return;
        }

        updateProblemChoices(selectedProblem);

        if (problemTitle) {
            problemTitle.textContent = selectedProblem.dataset.title;
        }

        if (problemStatement) {
            problemStatement.textContent = selectedProblem.dataset.statement;
        }

        if (selectedProblemDifficulty) {
            selectedProblemDifficulty.textContent = selectedProblem.dataset.difficulty;
        }

        if (problemDifficultyBadge) {
            const difficulty = selectedProblem.dataset.difficulty.toLowerCase();
            problemDifficultyBadge.textContent = selectedProblem.dataset.difficulty;
            problemDifficultyBadge.className = 'badge difficulte-badge difficulte-' + difficulty;
        }

        if (statementPrompt) {
            statementPrompt.textContent = selectedProblem.dataset.statement;
        }
    }

    if (problemSelect) {
        problemSelect.addEventListener('change', function () {
            updateProblemStatement();
        });
    }

    function updateEducationLevelGuidance() {
        if (!educationLevelSelect
            || !educationLevelCard
            || !educationLevelTitle
            || !educationLevelText
            || !recommendedProblemCard
            || !recommendedProblemTitle
            || !chooseRecommendedProblemButton
            || !problemSelect) {
            return;
        }

        const selectedLevel = educationLevelSelect.options[educationLevelSelect.selectedIndex];

        if (!selectedLevel || !selectedLevel.value) {
            educationLevelCard.hidden = true;
            recommendedProblemCard.hidden = true;
            return;
        }

        educationLevelTitle.textContent = 'Repère pour ton niveau · ' + selectedLevel.textContent.trim();
        educationLevelText.textContent = selectedLevel.dataset.guidance;
        educationLevelCard.hidden = false;

        const recommendedProblem = Array.from(problemSelect.options).find(function (option) {
            return option.dataset.learningLevel === selectedLevel.value;
        });

        if (!recommendedProblem) {
            recommendedProblemCard.hidden = true;
            return;
        }

        recommendedProblemTitle.textContent = recommendedProblem.dataset.title;
        chooseRecommendedProblemButton.dataset.problemId = recommendedProblem.value;
        recommendedProblemCard.hidden = false;
    }

    if (educationLevelSelect) {
        educationLevelSelect.addEventListener('change', updateEducationLevelGuidance);
        updateEducationLevelGuidance();
    }

    if (chooseRecommendedProblemButton && problemSelect) {
        chooseRecommendedProblemButton.addEventListener('click', function () {
            problemSelect.value = chooseRecommendedProblemButton.dataset.problemId;
            updateProblemStatement();
            problemSelect.focus();
        });
    }

    const graphDialog = document.getElementById('modale-graphe');
    const graphCanvas = document.getElementById('canvas-graphe');
    const graphStatus = document.getElementById('etat-graphe');
    const graphProgress = document.getElementById('progression-graphe');
    const graphDescription = document.getElementById('description-graphe');
    const openGraphButton = document.getElementById('ouvrir-graphe');
    const closeGraphButton = document.getElementById('fermer-graphe');
    const graphQuestionButtons = Array.from(document.querySelectorAll('[data-graphe-question]'));
    let activeGraphQuestion = 0;
    let maximumAvailableQuestion = 0;

    function selectedLabel(fieldId) {
        const field = document.getElementById(fieldId);

        if (!field || !field.value || !field.options) {
            return '';
        }

        return field.options[field.selectedIndex].textContent.trim();
    }

    function selectedRadio(fieldName) {
        return document.querySelector('input[name="' + fieldName + '"]:checked');
    }

    function isFilled(fieldId) {
        const field = document.getElementById(fieldId);
        return Boolean(field && field.value.trim());
    }

    function selectedAnswer(fieldId, detail) {
        const field = document.getElementById(fieldId);
        const option = field && field.options ? field.options[field.selectedIndex] : selectedRadio(fieldId);
        let coherent = option ? option.dataset.coherent : '';

        if (fieldId === 'example_result' && field && field.value) {
            const dataField = document.getElementById('data');
            const dataOption = dataField.options[dataField.selectedIndex];
            const expectedResult = dataOption ? dataOption.dataset.expectedResult : '';
            coherent = expectedResult ? String(expectedResult === field.value) : 'false';
        }

        const status = coherent === 'true'
            ? ' · Piste cohérente'
            : coherent === 'false'
                ? ' · À vérifier'
                : '';

        return {
            label: option ? option.textContent.trim() : '',
            detail: detail + status,
        };
    }

    function answeredQuestionNumbers() {
        return [
            isFilled('reformulation'),
            isFilled('data'),
            Boolean(selectedLabel('data_structure') && selectedLabel('data_type')),
            isFilled('objective'),
            Boolean(selectedLabel('result_type')),
            Boolean(selectedRadio('operation_choice')),
            Boolean(selectedRadio('operation_order_choice')),
            isFilled('example_result') && isFilled('confidence'),
        ];
    }

    function graphNodesForQuestion(questionNumber) {
        const problemOption = problemSelect && problemSelect.options[problemSelect.selectedIndex];
        const problemName = problemOption ? problemOption.dataset.title : '';
        const nodes = [{
            label: problemName || 'Problème à analyser',
            detail: 'Problème',
            question: 0,
            color: '#183b66',
        }];

        if (questionNumber >= 1) {
            const answer = selectedAnswer('reformulation', 'Reformulation · Q1');
            nodes.push({
                label: answer.label,
                detail: answer.detail,
                question: 1,
                color: '#2563a6',
            });
        }

        if (questionNumber >= 2) {
            const answer = selectedAnswer('data', 'Données d’entrée · Q2');
            nodes.push({
                label: answer.label,
                detail: answer.detail,
                question: 2,
                color: '#2563a6',
            });
        }

        if (questionNumber >= 3) {
            const structure = selectedAnswer('data_structure', 'Structure des données · Q3');
            const type = selectedAnswer('data_type', 'Type de données · Q3');
            nodes.push({
                label: [structure.label, type.label].filter(Boolean).join(' · '),
                detail: [structure.detail, type.detail].filter(Boolean).join(' · '),
                question: 3,
                color: '#2563a6',
            });
        }

        if (questionNumber >= 4) {
            const answer = selectedAnswer('objective', 'Résultat attendu · Q4');
            nodes.push({
                label: answer.label,
                detail: answer.detail,
                question: 4,
                color: '#d97706',
            });
        }

        if (questionNumber >= 5) {
            const answer = selectedAnswer('result_type', 'Nature du résultat · Q5');
            nodes.push({
                label: answer.label,
                detail: answer.detail,
                question: 5,
                color: '#d97706',
            });
        }

        if (questionNumber >= 6) {
            const answer = selectedAnswer('operation_choice', 'Démarche choisie · Q6');
            nodes.push({
                label: answer.label || 'Démarche non précisée',
                detail: answer.detail,
                question: 6,
                color: '#16806b',
            });
        }

        if (questionNumber >= 7) {
            const answer = selectedAnswer('operation_order_choice', 'Ordre choisi · Q7');
            nodes.push({
                label: answer.label || 'Ordre non précisé',
                detail: answer.detail,
                question: 7,
                color: '#16806b',
            });
        }

        if (questionNumber >= 8) {
            const data = selectedLabel('data');
            const result = selectedAnswer('example_result', 'Résultat de vérification · Q8');
            nodes.push({
                label: 'Données : ' + data + ' · Résultat : ' + result.label,
                detail: result.detail,
                question: 8,
                color: '#7c3aed',
            });
        }

        return nodes;
    }

    function drawGraph(nodes, canvasTarget) {
        if (!canvasTarget) {
            return;
        }

        const context = canvasTarget.getContext('2d');

        if (!context) {
            if (graphStatus) {
                graphStatus.textContent = 'Le dessin du graphe n’est pas disponible dans ce navigateur.';
            }
            return;
        }

        const columns = 4;
        const nodeWidth = 204;
        const nodeHeight = 96;
        const horizontalGap = 40;
        const verticalGap = 56;
        const padding = 28;
        const rows = Math.max(1, Math.ceil(nodes.length / columns));
        const width = padding * 2 + columns * nodeWidth + (columns - 1) * horizontalGap;
        const height = padding * 2 + rows * nodeHeight + (rows - 1) * verticalGap;
        const pixelRatio = window.devicePixelRatio || 1;

        canvasTarget.width = width * pixelRatio;
        canvasTarget.height = height * pixelRatio;
        canvasTarget.style.width = width + 'px';
        canvasTarget.style.height = height + 'px';
        context.scale(pixelRatio, pixelRatio);
        context.fillStyle = '#f6f9fc';
        context.fillRect(0, 0, width, height);
        context.font = '14px system-ui, sans-serif';

        function positionFor(index) {
            const row = Math.floor(index / columns);
            const positionInRow = index % columns;
            const column = row % 2 === 0 ? positionInRow : columns - positionInRow - 1;

            return {
                x: padding + column * (nodeWidth + horizontalGap),
                y: padding + row * (nodeHeight + verticalGap),
            };
        }

        for (let index = 0; index < nodes.length - 1; index++) {
            const source = positionFor(index);
            const target = positionFor(index + 1);
            const sourceX = source.x + nodeWidth / 2;
            const sourceY = source.y + nodeHeight / 2;
            const targetX = target.x + nodeWidth / 2;
            const targetY = target.y + nodeHeight / 2;
            const deltaX = targetX - sourceX;
            const deltaY = targetY - sourceY;
            const scale = Math.min(
                nodeWidth / 2 / Math.max(Math.abs(deltaX), 1),
                nodeHeight / 2 / Math.max(Math.abs(deltaY), 1),
            );
            const startX = sourceX + deltaX * scale;
            const startY = sourceY + deltaY * scale;
            const endX = targetX - deltaX * scale;
            const endY = targetY - deltaY * scale;
            const angle = Math.atan2(endY - startY, endX - startX);

            context.strokeStyle = '#8da3ba';
            context.fillStyle = '#8da3ba';
            context.lineWidth = 2;
            context.beginPath();
            context.moveTo(startX, startY);
            context.lineTo(endX, endY);
            context.stroke();
            context.beginPath();
            context.moveTo(endX, endY);
            context.lineTo(endX - 10 * Math.cos(angle - Math.PI / 6), endY - 10 * Math.sin(angle - Math.PI / 6));
            context.lineTo(endX - 10 * Math.cos(angle + Math.PI / 6), endY - 10 * Math.sin(angle + Math.PI / 6));
            context.closePath();
            context.fill();
        }

        nodes.forEach(function (node, index) {
            const position = positionFor(index);
            const lines = [];
            const words = node.label.split(/\s+/);
            let line = '';

            words.forEach(function (word) {
                const candidate = line ? line + ' ' + word : word;

                if (context.measureText(candidate).width > nodeWidth - 28 && line) {
                    lines.push(line);
                    line = word;
                } else {
                    line = candidate;
                }
            });

            if (line) {
                lines.push(line);
            }

            context.fillStyle = '#ffffff';
            context.strokeStyle = node.color;
            context.lineWidth = 2;
            context.beginPath();
            context.roundRect(position.x, position.y, nodeWidth, nodeHeight, 12);
            context.fill();
            context.stroke();
            context.fillStyle = node.color;
            context.font = '600 12px system-ui, sans-serif';
            context.fillText(node.detail, position.x + 14, position.y + 24, nodeWidth - 28);
            context.fillStyle = '#172b43';
            context.font = '14px system-ui, sans-serif';

            lines.slice(0, 3).forEach(function (textLine, lineIndex) {
                context.fillText(textLine, position.x + 14, position.y + 49 + lineIndex * 18, nodeWidth - 28);
            });
        });
    }

    function updateGraph() {
        if (!graphDialog || !graphCanvas) {
            return;
        }

        updateExampleResultCoherence();
        const previousAvailableQuestion = maximumAvailableQuestion;
        const answers = answeredQuestionNumbers();
        maximumAvailableQuestion = 0;

        for (let index = 0; index < answers.length; index++) {
            if (!answers[index]) {
                break;
            }

            maximumAvailableQuestion = index + 1;
        }

        activeGraphQuestion = previousAvailableQuestion === maximumAvailableQuestion
            ? Math.min(activeGraphQuestion, maximumAvailableQuestion)
            : maximumAvailableQuestion;
        graphQuestionButtons.forEach(function (button) {
            const questionNumber = Number(button.dataset.grapheQuestion);
            button.disabled = questionNumber > maximumAvailableQuestion;
            button.classList.toggle('active', questionNumber === activeGraphQuestion);
            button.setAttribute('aria-pressed', questionNumber === activeGraphQuestion ? 'true' : 'false');
        });

        const nodes = graphNodesForQuestion(activeGraphQuestion);
        const progressMessage = maximumAvailableQuestion === 0
            ? 'Réponds à la première question pour voir apparaître tes réponses dans le schéma.'
            : 'Tes réponses sont affichées jusqu’à la question ' + maximumAvailableQuestion + ' sur 8.';

        graphStatus.textContent = activeGraphQuestion === 0
            ? 'Le schéma montre le problème à analyser.'
            : 'Le schéma montre tes réponses jusqu’à la question ' + activeGraphQuestion + '.';

        if (graphProgress) {
            graphProgress.textContent = progressMessage;
        }

        graphDescription.replaceChildren();
        const descriptionTitle = document.createElement('p');
        descriptionTitle.className = 'fw-semibold mb-2';
        descriptionTitle.textContent = activeGraphQuestion === 0
            ? 'Problème à analyser :'
            : 'Tes réponses jusqu’à la question ' + activeGraphQuestion + ' :';
        graphDescription.appendChild(descriptionTitle);
        const descriptionList = document.createElement('ol');

        nodes.forEach(function (node, index) {
            const item = document.createElement('li');
            const stepLabel = index === 0 ? 'Problème : ' : 'Étape ' + index + ' : ';
            item.textContent = stepLabel + node.detail + ' — ' + node.label;
            descriptionList.appendChild(item);
        });

        graphDescription.appendChild(descriptionList);
        drawGraph(nodes, graphCanvas);
    }

    if (openGraphButton && graphDialog) {
        openGraphButton.addEventListener('click', function () {
            updateGraph();
            graphDialog.showModal();
        });
    }

    if (closeGraphButton && graphDialog) {
        closeGraphButton.addEventListener('click', function () {
            graphDialog.close();
        });
    }

    graphQuestionButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activeGraphQuestion = Number(button.dataset.grapheQuestion);
            updateGraph();
        });
    });

    document.addEventListener('input', updateGraph);
    document.addEventListener('change', updateGraph);

    const resultGraphCanvas = document.getElementById('canvas-graphe-resultat');
    if (resultGraphCanvas) {
        const resultGraphNodes = JSON.parse(resultGraphCanvas.dataset.graphNodes);
        drawGraph(resultGraphNodes, resultGraphCanvas);
    }

    updateGraph();
});
