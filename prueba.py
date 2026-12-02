
import numpy as np
import matplotlib.pyplot as plt
from collections import deque

# Definimos los parámetros del sistema.
tasa_llegada = 8
tasa_servicio = 10
numero_clientes = 1000

# Fijamos la semilla para reproducir los resultados.
generador = np.random.default_rng(42)

# Generamos los tiempos entre llegadas en horas.
intervalos_llegada = generador.exponential(
    1 / tasa_llegada, numero_clientes
)

# Calculamos los instantes de llegada.
llegadas = np.cumsum(intervalos_llegada)

# Generamos los tiempos de servicio.
servicios = generador.exponential(
    1 / tasa_servicio, numero_clientes
)

# Creamos una cola FIFO de tiempos de finalización.
cola = deque()

# Guardamos los tiempos de espera individuales.
esperas = []

# Inicialmente el cajero está libre.
fin_anterior = 0.0

# Simulamos la llegada y atención de cada cliente.
for llegada, servicio in zip(llegadas, servicios):

    # Retiramos de la cola los clientes ya atendidos.
    while cola and cola[0] <= llegada:
        cola.popleft()

    # El cliente espera si el cajero está ocupado.
    inicio = max(llegada, fin_anterior)

    # Calculamos su tiempo de espera.
    espera = inicio - llegada
    esperas.append(espera)

    # Calculamos el instante de salida.
    fin_anterior = inicio + servicio

    # Agregamos el cliente a la cola de finalizaciones.
    cola.append(fin_anterior)

# Calculamos el promedio empírico en minutos.
wq_empirico = np.mean(esperas) * 60

# Calculamos el valor teórico en minutos.
wq_teorico = (
    tasa_llegada /
    (tasa_servicio * (tasa_servicio - tasa_llegada))
) * 60

# Calculamos el error relativo porcentual.
error = abs(wq_empirico - wq_teorico) / wq_teorico * 100

# Mostramos los resultados.
print(f"Wq empírico: {wq_empirico:.2f} min")
print(f"Wq teórico: {wq_teorico:.2f} min")
print(f"Error relativo: {error:.2f}%")

# Calculamos el promedio acumulado de las esperas.
promedio_acumulado = (
    np.cumsum(esperas) /
    np.arange(1, numero_clientes + 1)
) * 60

# Dibujamos la evolución del promedio empírico.
plt.figure(figsize=(10, 5))
plt.plot(
    promedio_acumulado,
    label="Wq empírico acumulado"
)

# Dibujamos la referencia teórica.
plt.axhline(
    wq_teorico,
    color="red",
    linestyle="--",
    label="Wq teórico = 24 min"
)

# Añadimos títulos y etiquetas.
plt.title("Simulación M/M/1 - 1000 clientes")
plt.xlabel("Número de clientes")
plt.ylabel("Tiempo promedio de espera (min)")
plt.grid(alpha=0.3)
plt.legend()

# Mostramos el gráfico.
plt.tight_layout()
plt.show()
