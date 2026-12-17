-- Dados iniciais: os 6 serviços da clínica (INSERT OR IGNORE: pode correr-se mais do que uma vez)
INSERT OR IGNORE INTO servicos
    (id, chave, nome, descricao_curta, descricao, duracao_min, duracao_texto, preco, dias, hora_inicio, hora_fim)
VALUES
    (1, 'gel', 'Unhas de Gel',
     'Unhas de gel impecáveis, resistentes e com acabamento perfeito para o dia a dia.',
     'Construção e manutenção de unhas de gel com acabamento impecável, resistentes e adaptadas ao seu estilo.',
     75, '75 min', 25, '1,2,3,4,5,6', '09:00', '19:00'),
    (2, 'laser', 'Depilação a Laser',
     'Tecnologia avançada de díodo para uma depilação definitiva, segura e altamente eficaz.',
     'Tecnologia laser díodo de última geração para eliminação progressiva e segura dos pelos, adequada a todos os fototipos.',
     90, '30 - 90 min', 35, '3,4,5,6', '09:00', '19:00'),
    (3, 'manicure', 'Manicure',
     'Cuidados profissionais para unhas e mãos cuidadas, com esmaltação clássica ou verniz gel.',
     'Cuidado especializado das mãos, tratamento de cutículas e esmaltação perfeita com produtos de alta qualidade.',
     40, '40 min', 15, '1,2,3,4,5', '09:00', '18:30'),
    (4, 'pedicure', 'Pedicure',
     'Tratamento completo para pés suaves, bem-estar e unhas perfeitamente cuidadas.',
     'Tratamento estético e relaxante para pés, remoção de calosidades, hidratação profunda e cuidado das unhas.',
     50, '50 min', 20, '1,2,3,4,5,6', '09:00', '18:30'),
    (5, 'facial', 'Tratamentos Faciais',
     'Limpezas de pele, hidratações profundas e rituais rejuvenescedores para o rosto.',
     'Limpeza de pele profunda, peelings e rituais de rejuvenescimento adaptados às necessidades específicas da sua pele.',
     60, '60 min', 40, '1,2,3,4,5,6', '09:00', '19:00'),
    (6, 'pestanas', 'Extensão de Pestanas',
     'Olhar marcante e natural com a técnica fio a fio ou volume russo de alta durabilidade.',
     'Técnica fio a fio ou volume russo para conferir maior comprimento, curvatura e densidade ao seu olhar de forma natural.',
     90, '90 min', 45, '2,3,4,5,6', '10:00', '19:00');
